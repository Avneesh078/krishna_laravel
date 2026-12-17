<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    public function test_login_page_loads_and_account_needs_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in to LookOn')->assertSee(route('register.show'));
        $this->get('/register')->assertOk()->assertSee('Create your account')->assertSee('Dealer / Retailer');
        $this->get('/register?type[]=x')->assertOk();
        $this->get('/login?tab=register&dealer=1')->assertRedirect('/register?type=dealer');
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_register_logs_in_and_shows_own_orders(): void
    {
        $this->order(['phone' => '9876543210'], [['Eyesera Dome', 3100, 2]]);
        $this->order(['phone' => '9123456780'], [['Someone Else Camera', 999, 1]]);

        $this->post('/register', ['name' => 'Ravi Kumar', 'phone' => '+91 98765 43210', 'email' => 'Ravi@Example.com', 'password' => 'secret123'])
            ->assertRedirect('/account');

        $customer = Customer::firstOrFail();
        $this->assertSame('9876543210', $customer->phone);
        $this->assertSame('ravi@example.com', $customer->email);
        $this->assertNotSame('secret123', $customer->password);
        $this->assertAuthenticatedAs($customer, 'customer');

        $this->get('/account')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/account')->assertOk()->assertSee('Hello, Ravi Kumar')->assertSee('2 × Eyesera Dome')->assertDontSee('Someone Else Camera');
        $this->get('/login')->assertRedirect('/account');
    }

    public function test_account_shows_addresses_saved_lists_and_buy_again(): void
    {
        $customer = Customer::create(['name' => 'Ravi Kumar', 'phone' => '9876543210', 'password' => 'secret123', 'is_dealer' => false]);
        $product = $this->product(['name' => 'Eyesera Dome', 'brand' => 'Eyesera']);
        $order = \App\Models\Order::create(['customer_name' => 'Ravi Kumar', 'phone' => '9876543210', 'method' => 'delivery', 'address' => 'House 12, Civil Lines', 'subtotal' => 900, 'status' => 'confirmed']);
        $order->items()->create(['product_slug' => $product->slug, 'product_name' => 'Eyesera Dome', 'unit_price' => 900, 'qty' => 1]);

        $this->actingAs($customer, 'customer')->get('/account')->assertOk()
            ->assertSee('House 12, Civil Lines')->assertSee('Buy again')->assertSee($order->number().' is in progress')
            ->assertSee('follow-brand:eyesera', false)->assertSee('follow:'.make_slug(config('site.name')), false);
    }

    public function test_register_rejects_taken_phone_and_needs_business_name_for_dealers(): void
    {
        Customer::create(['name' => 'Ravi', 'phone' => '9876543210', 'password' => 'secret123']);

        $this->post('/register', ['name' => 'Other', 'phone' => '9876543210', 'password' => 'secret123'])->assertSessionHasErrors('phone');
        $this->post('/register', ['name' => 'Shop', 'phone' => '9000000001', 'password' => 'secret123', 'is_dealer' => '1'])->assertSessionHasErrors('business_name');
        $this->post('/register', ['name' => 'Short', 'phone' => '9000000002', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->assertSame(1, Customer::count());
    }

    public function test_dealer_sign_up_goes_on_to_the_application_with_details_filled_in(): void
    {
        $this->post('/register', ['type' => 'dealer', 'is_dealer' => '1', 'name' => 'Ramesh Gupta', 'business_name' => 'Shree Ram Electronics',
            'phone' => '9876543210', 'email' => 'ram@example.com', 'password' => 'secret123', 'gstin' => '23ABCDE1234F1Z5', 'categories' => ['cctv']])
            ->assertRedirect('/dealer-registration');

        $this->assertAuthenticated('customer');
        $this->assertNull(session()->getOldInput('password'));
        $this->get('/dealer-registration')->assertOk()->assertSee('Shree Ram Electronics')->assertSee('23ABCDE1234F1Z5');
    }

    public function test_login_with_phone_or_email_and_logout(): void
    {
        Customer::create(['name' => 'Ravi', 'phone' => '9876543210', 'email' => 'ravi@example.com', 'password' => 'secret123']);

        $this->post('/login', ['login' => '9876543210', 'password' => 'wrong-pass'])->assertSessionHasErrors('login');
        $this->assertGuest('customer');

        $this->post('/login', ['login' => '+91 98765 43210', 'password' => 'secret123'])->assertRedirect('/account');
        $this->assertAuthenticated('customer');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest('customer');

        $this->post('/login', ['login' => 'RAVI@example.com', 'password' => 'secret123'])->assertRedirect('/account');
        $this->assertAuthenticated('customer');
    }

    public function test_tampered_account_forms_do_not_crash(): void
    {
        $this->post('/login', ['login' => ['x'], 'password' => ['y']])->assertSessionHasErrors('login');
        $this->post('/register', ['name' => ['x'], 'phone' => ['1'], 'email' => ['a'], 'password' => ['b'], 'is_dealer' => ['1']])
            ->assertSessionHasErrors(['name', 'phone', 'email', 'password']);
        $this->assertSame(0, Customer::count());
    }
}
