<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Services\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin' => true]);
    }

    public function test_admin_pages_need_sign_in(): void
    {
        $order = $this->order();
        foreach (['/admin', '/admin/orders', "/admin/orders/{$order->id}", '/admin/orders/export'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->post('/admin/login', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/admin/login', ['password' => 'test-password'])->assertRedirect('/admin');
    }

    public function test_admin_pages_load(): void
    {
        $order = $this->order();
        $product = $this->product();

        foreach (['/admin', '/admin/orders', "/admin/orders/{$order->id}", "/admin/orders/{$order->id}/receipt",
            '/admin/products', '/admin/products/new', "/admin/products/{$product->id}", '/admin/categories'] as $url) {
            $this->admin()->get($url)->assertOk();
        }
    }

    public function test_orders_list_pages_through_all_orders(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->order();
        }
        $oldest = Order::min('id');

        $this->admin()->get('/admin/orders')->assertOk()->assertSee('Page 1 of 2')->assertDontSee(order_number($oldest));
        $this->admin()->get('/admin/orders?page=2')->assertOk()->assertSee(order_number($oldest));
    }

    public function test_orders_filter_by_india_date(): void
    {
        // 20 Nov 23:00 in India is 17:30 UTC the same day; 21 Nov 01:00 in India is 19:30 UTC on 20 Nov.
        $late = $this->order(['customer_name' => 'Late Evening', 'created_at' => '2026-11-20 17:30:00']);
        $early = $this->order(['customer_name' => 'Early Morning', 'created_at' => '2026-11-20 19:30:00']);

        $this->admin()->get('/admin/orders?from=2026-11-21&to=2026-11-21')
            ->assertSee('Early Morning')->assertDontSee('Late Evening');
    }

    public function test_order_note_and_status_are_saved(): void
    {
        $order = $this->order();

        $this->admin()->post("/admin/orders/{$order->id}/note", ['admin_note' => 'Paid in cash'])->assertRedirect();
        $this->admin()->post("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertRedirect();
        $this->admin()->post("/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertSessionHasErrors('status');

        $order->refresh();
        $this->assertSame('Paid in cash', $order->admin_note);
        $this->assertSame('confirmed', $order->status);
        $this->admin()->get("/admin/orders/{$order->id}")->assertSee('Paid in cash');
    }

    public function test_orders_export_as_csv(): void
    {
        $this->order(['customer_name' => 'Asha Devi', 'status' => 'delivered'], [['DC Cable', 50, 4]]);
        $this->order(['customer_name' => 'Hidden Person', 'status' => 'new']);

        $csv = $this->admin()->get('/admin/orders/export?status=delivered')->assertOk()->streamedContent();

        $this->assertStringContainsString('Asha Devi', $csv);
        $this->assertStringContainsString('4 x DC Cable', $csv);
        $this->assertStringNotContainsString('Hidden Person', $csv);
    }

    public function test_dashboard_sales_leave_out_cancelled_orders(): void
    {
        $this->order(['status' => 'confirmed'], [['Camera', 1200, 1]]);
        $this->order(['status' => 'cancelled'], [['Camera', 9900, 1]]);

        // ₹9,900 still shows in the latest orders list, but never inside a sales total.
        $this->admin()->get('/admin')->assertOk()->assertSee('₹1,200')->assertDontSee('₹11,100')->assertSee('1 sold');
    }

    public function test_duplicate_makes_hidden_copy_with_own_photos(): void
    {
        if (! is_dir(Media::dir())) {
            mkdir(Media::dir(), 0755, true);
        }
        $name = '00000000-0000-0000-0000-000000000001.webp';
        file_put_contents(Media::dir().DIRECTORY_SEPARATOR.$name, 'photo');
        $product = $this->product(['images' => ["/media/{$name}", '/catalog/placeholder.jpg'], 'featured' => true]);

        try {
            $this->admin()->post("/admin/products/{$product->id}/duplicate")->assertRedirect();
            $this->admin()->post("/admin/products/{$product->id}/duplicate")->assertRedirect();

            $copies = Product::where('id', '<>', $product->id)->orderBy('id')->get();
            $this->assertSame([$product->slug.'-copy', $product->slug.'-copy-2'], $copies->pluck('slug')->all());
            $copy = $copies[0];
            $this->assertFalse($copy->listed);
            $this->assertFalse($copy->featured);
            $this->assertNotSame("/media/{$name}", $copy->images[0]);
            $this->assertSame('/catalog/placeholder.jpg', $copy->images[1]);

            // Deleting the copy leaves the original's photo in place.
            $this->admin()->delete("/admin/products/{$copy->id}");
            $this->assertFileExists(Media::dir().DIRECTORY_SEPARATOR.$name);
        } finally {
            Media::delete(Product::pluck('images')->flatten()->all());
        }
    }

    public function test_product_video_must_be_a_real_file(): void
    {
        $product = $this->product();
        $fields = fn ($video) => [
            '_method' => 'PUT', 'name' => $product->name, 'brand' => $product->brand, 'category' => 'cameras',
            'price' => '1000', 'listed' => '1', 'in_stock' => '1', 'video' => $video, 'sort_order' => '10',
        ];

        $this->admin()->post("/admin/products/{$product->id}", $fields('dynexa-bullet'))->assertRedirect();
        $this->assertSame('dynexa-bullet', $product->refresh()->video);

        $this->admin()->post("/admin/products/{$product->id}", $fields('../../.env'))->assertRedirect();
        $this->assertNull($product->refresh()->video);
    }

    public function test_product_seller_is_saved_and_blank_means_the_store(): void
    {
        $product = $this->product();
        $fields = fn ($seller) => [
            '_method' => 'PUT', 'name' => $product->name, 'brand' => $product->brand, 'category' => 'cameras',
            'price' => '1000', 'listed' => '1', 'in_stock' => '1', 'seller' => $seller, 'sort_order' => '10',
        ];

        $this->admin()->post("/admin/products/{$product->id}", $fields('Rewa Tech Traders'))->assertRedirect();
        $this->assertSame('Rewa Tech Traders', $product->refresh()->seller);
        $this->get("/products/{$product->slug}")->assertSee('Rewa Tech Traders');

        $this->admin()->post("/admin/products/{$product->id}", $fields('  '))->assertRedirect();
        $this->assertNull($product->refresh()->seller);
        $this->assertSame(config('site.name'), $product->sellerName());
    }

    public function test_tampered_admin_inputs_do_not_crash(): void
    {
        $this->post('/admin/login', ['password' => ['x']])->assertRedirect();
        $this->admin()->get('/admin/products?q[]=x&show[]=1&category[]=x')->assertOk();
        $this->admin()->get('/admin/orders?q[]=x&status[]=new')->assertOk();
        $this->admin()->get('/admin/invoices?q[]=x&fy[]=1')->assertOk();
        $this->admin()->get('/admin/invoices/new?order[]=1')->assertOk();
    }
}
