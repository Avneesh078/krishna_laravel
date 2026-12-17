<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DealerApplication;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class DealerPanelTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    private function customer(): Customer
    {
        return Customer::create(['name' => 'Sunil', 'phone' => '9876501234', 'password' => 'secret123']);
    }

    private function application(string $status = 'approved'): DealerApplication
    {
        return DealerApplication::create([
            'business_name' => 'Sunil Mobile Point', 'owner_name' => 'Sunil', 'business_type' => 'Mobile Shop', 'mobile' => '9876501234',
            'email' => 'sunil@example.com', 'city' => 'Rewa', 'address' => 'Station Road, Rewa', 'categories' => [['key' => 'mobile', 'volume' => 'Under ₹50k / month']],
            'status' => $status,
        ]);
    }

    public function test_only_approved_dealers_open_the_panel(): void
    {
        $this->get('/dealer')->assertRedirect('/login');

        $customer = $this->customer();
        $this->actingAs($customer, 'customer')->get('/dealer')->assertRedirect('/account');
        $this->actingAs($customer, 'customer')->get('/account')->assertOk()->assertSee('Become a dealer')->assertDontSee('Dealer prices &amp; bulk order', false);

        $application = $this->application('new');
        $this->actingAs($customer->fresh(), 'customer')->get('/dealer/prices')->assertRedirect('/account')
            ->assertSessionHas('status', 'Your dealer application is being reviewed. The dealer panel opens once it is approved.');

        $application->update(['status' => 'approved']);
        $customer = $customer->fresh();
        foreach (['/dealer', '/dealer/prices', '/dealer/orders'] as $url) {
            $this->actingAs($customer, 'customer')->get($url)->assertOk()->assertSee($application->number())->assertHeader('Cache-Control', 'no-store, private');
        }
        $this->actingAs($customer, 'customer')->get('/account')->assertSee('Open dealer panel')->assertSee('Dealer prices &amp; bulk order', false);
    }

    public function test_approved_dealers_land_on_the_panel_after_login(): void
    {
        $this->customer();
        $this->post('/login', ['login' => '9876501234', 'password' => 'secret123'])->assertRedirect('/account');
        $this->post('/logout');
        $this->application();
        $this->post('/login', ['login' => '9876501234', 'password' => 'secret123'])->assertRedirect('/dealer');
    }

    public function test_dealer_prices_show_only_in_the_panel(): void
    {
        $this->application();
        $camera = $this->product(['name' => 'Dealer Cam', 'price' => 1999, 'dealer_price' => 1777]);
        $plain = $this->product(['name' => 'Plain Cam', 'price' => 1500]);

        $page = $this->actingAs($this->customer(), 'customer')->get('/dealer/prices')->assertOk();
        $page->assertSee('₹1,777')->assertSee('Save ₹222')->assertSee('Ask for bulk rate');
        $this->get('/products/'.$camera->slug)->assertOk()->assertDontSee('1,777')->assertDontSee('1777');
        $this->get('/shop')->assertDontSee('1777');
        $this->assertSame(1500, $plain->dealerPrice());

        // A dealer never pays more than the store price, even if the store price drops later.
        $camera->update(['price' => 1600]);
        $this->assertSame(1600, $camera->fresh()->dealerPrice());
    }

    public function test_bulk_order_uses_dealer_prices_from_the_database(): void
    {
        $this->application();
        $customer = $this->customer();
        $camera = $this->product(['price' => 1999, 'dealer_price' => 1777]);
        $plain = $this->product(['price' => 1500]);
        $gone = $this->product(['in_stock' => false]);

        $this->actingAs($customer, 'customer')->post('/dealer/orders', [
            'qty' => [$camera->slug => '10', $plain->slug => '2', 'not-a-product-but-empty' => ''],
            'method' => 'delivery', 'address' => 'Station Road, Rewa', 'note' => 'Need by Saturday', 'price' => '1',
        ])->assertSessionMissing('orderError')->assertRedirect('/dealer/orders');

        $order = Order::with('items')->sole();
        $this->assertSame('dealer', $order->channel);
        $this->assertSame('9876501234', $order->phone);
        $this->assertSame('Sunil Mobile Point (Sunil)', $order->customer_name);
        $this->assertSame(10 * 1777 + 2 * 1500, $order->subtotal);
        $this->assertSame([1777, 1500], $order->items->pluck('unit_price')->all());
        $this->actingAs($customer, 'customer')->get('/dealer/orders')->assertSee($order->number())->assertSee('Dealer order');
        $this->withSession(['admin' => true])->get('/admin/orders?channel=dealer')->assertSee($order->number())->assertSee('Dealer');

        // Rejected: nothing entered, out of stock, unknown product, bad numbers, no address.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach ([
            ['qty' => [$camera->slug => '0'], 'method' => 'pickup'],
            ['qty' => [$gone->slug => '1'], 'method' => 'pickup'],
            ['qty' => ['no-such-product' => '1'], 'method' => 'pickup'],
            ['qty' => [$camera->slug => '-3'], 'method' => 'pickup'],
            ['qty' => [$camera->slug => '1.5'], 'method' => 'pickup'],
            ['qty' => [$camera->slug => '5000'], 'method' => 'pickup'],
            ['qty' => [$camera->slug => ['1']], 'method' => 'pickup'],
            ['qty' => 'everything', 'method' => 'pickup'],
            ['qty' => [$camera->slug => '1'], 'method' => 'drone'],
            ['qty' => [$camera->slug => '1'], 'method' => 'delivery', 'address' => ''],
        ] as $bad) {
            $this->actingAs($customer, 'customer')->from('/dealer/prices')->post('/dealer/orders', $bad)
                ->assertRedirect('/dealer/prices')->assertSessionHas('orderError');
        }
        $this->assertSame(1, Order::count());

        // Not a dealer: no ordering at dealer prices.
        $other = Customer::create(['name' => 'Walk-in', 'phone' => '9876509999', 'password' => 'secret123']);
        $this->actingAs($other, 'customer')->post('/dealer/orders', ['qty' => [$camera->slug => '1'], 'method' => 'pickup'])->assertRedirect('/account');
        $this->assertSame(1, Order::count());
    }

    public function test_admin_sets_dealer_price_and_sees_dealer_login_status(): void
    {
        $product = $this->product(['price' => 2000]);
        $admin = $this->withSession(['admin' => true]);
        $form = fn (array $fields) => array_merge([
            'name' => $product->name, 'slug' => $product->slug, 'brand' => 'Eyesera', 'category' => 'cameras', 'price' => '2000',
            'summary' => 'A test camera.', 'listed' => '1', 'in_stock' => '1',
        ], $fields);

        $admin->put("/admin/products/{$product->id}", $form(['dealer_price' => '2500']))->assertSessionHas('error');
        $this->assertNull($product->fresh()->dealer_price);
        $admin->put("/admin/products/{$product->id}", $form(['dealer_price' => '₹1,750']));
        $this->assertSame(1750, $product->fresh()->dealer_price);
        $admin->get("/admin/products/{$product->id}")->assertSee('Dealer price');
        $admin->put("/admin/products/{$product->id}", $form(['dealer_price' => '']));
        $this->assertNull($product->fresh()->dealer_price);

        $application = $this->application();
        $admin->get("/admin/dealers/{$application->id}")->assertSee('No store account with +91 9876501234 yet')->assertSee('Send login link on WhatsApp');
        $this->customer();
        $admin->get("/admin/dealers/{$application->id}")->assertSee('They can open the dealer panel now.');
    }

    public function test_customer_edits_profile_and_changes_password(): void
    {
        $customer = $this->customer();
        Customer::create(['name' => 'Taken', 'phone' => '9876500000', 'email' => 'taken@example.com', 'password' => 'secret123']);

        $this->actingAs($customer, 'customer')->post('/account/profile', ['name' => 'Sunil Kumar', 'email' => 'Sunil@Example.com'])
            ->assertRedirect('/account')->assertSessionHas('status', 'Your details are saved.');
        $this->assertSame('Sunil Kumar', $customer->fresh()->name);
        $this->assertSame('sunil@example.com', $customer->fresh()->email);
        $this->actingAs($customer, 'customer')->post('/account/profile', ['name' => 'S', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors(['name', 'email']);
        $this->actingAs($customer, 'customer')->post('/account/profile', ['name' => ['x'], 'email' => ['y'], 'phone' => '9000000000'])
            ->assertSessionHasErrors('name');
        $this->assertSame('9876501234', $customer->fresh()->phone);

        $this->actingAs($customer, 'customer')->post('/account/password', ['current_password' => 'wrong-one', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($customer, 'customer')->post('/account/password', ['current_password' => 'secret123', 'password' => 'newsecret1', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
        $this->actingAs($customer, 'customer')->post('/account/password', ['current_password' => 'secret123', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertRedirect('/account');
        $this->post('/logout');
        $this->post('/login', ['login' => '9876501234', 'password' => 'secret123'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '9876501234', 'password' => 'newsecret1'])->assertRedirect('/account');

        $this->post('/logout');
        $this->post('/account/profile', ['name' => 'Guest'])->assertRedirect('/login');
    }
}
