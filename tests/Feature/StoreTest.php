<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    public function test_store_pages_load(): void
    {
        $product = $this->product();

        foreach (['/', '/shop', '/services', '/contact', '/checkout', '/kit-builder', '/track', "/products/{$product->slug}"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/products/not-a-product')->assertNotFound();
    }

    public function test_category_pages_filter_sort_and_page(): void
    {
        $cheap = $this->product(['name' => 'Cheap Dome Camera', 'price' => 400, 'brand' => 'Dynexa']);
        $dear = $this->product(['name' => 'Dear Bullet Camera', 'price' => 3000, 'brand' => 'Eyesera']);

        $this->get('/category/security')->assertOk()->assertSee($cheap->name)->assertSee($dear->name);
        $this->get('/category/security?brand[]=Eyesera')->assertOk()->assertSee('Showing 1–1 of 1 products');
        $this->get('/category/security?sort=high')->assertOk()->assertSeeInOrder([$dear->name, $cheap->name]);
        $this->get('/category/security?sort=low')->assertOk()->assertSeeInOrder([$cheap->name, $dear->name]);
        $this->get('/category/mobile')->assertOk()->assertSee('New stock arriving soon');
        $this->get('/category/not-a-category')->assertNotFound();
        $this->get('/category/security?min=1000')->assertOk()->assertSee('Showing 1–1 of 1 products')->assertSee($dear->name);
        $this->get('/category/security?max=1000')->assertOk()->assertSee('Showing 1–1 of 1 products')->assertSee($cheap->name);
        $this->get('/category/security?min[]=1&max=abc&sort=new')->assertOk()->assertSeeInOrder([$dear->name, $cheap->name]);
    }

    public function test_mobile_and_computer_categories_and_brands_directory(): void
    {
        foreach (['mobile', 'computer'] as $slug) {
            \App\Models\Category::firstOrCreate(['slug' => $slug], ['label' => ucfirst($slug)]);
        }
        $this->product(['name' => 'Test Fast Charger', 'brand' => 'Portronics', 'category' => 'mobile']);
        $this->product(['name' => 'Test Wireless Mouse', 'brand' => 'Logitech', 'category' => 'computer']);

        $listed = fn (string $url) => $this->get($url)->assertOk()->viewData('page')->pluck('name')->all();
        $this->assertSame(['Test Fast Charger'], $listed('/category/mobile'));
        $this->assertSame(['Test Wireless Mouse'], $listed('/category/computer'));
        $this->get('/category/mobile')->assertDontSee('Build your CCTV kit');
        $this->get('/brands')->assertOk()->assertSee('Portronics')->assertSee('Logitech')
            ->assertSee('href="'.route('brand', 'logitech').'"', false)->assertDontSee('Official store');
    }

    public function test_brand_page_shows_real_products_and_keeps_sample_details_off(): void
    {
        config(['marketplace.sample' => false]);
        $this->product(['name' => 'Eyesera Test Dome Camera', 'brand' => 'Eyesera']);
        $this->get('/brands/eyesera')->assertOk()->assertSee('Popular Eyesera products')->assertSee('Where to buy')
            ->assertSee(route('store.page', make_slug(config('site.name'))))
            ->assertDontSee('VERIFIED BRAND')->assertDontSee('Customer reviews')->assertDontSee('Official Store');

        config(['brands.eyesera' => ['about' => 'Real words about Eyesera.']]);
        $this->get('/brands/eyesera')->assertSee('Real words about Eyesera.');

        config(['marketplace.sample' => true]);
        $this->get('/brands/eyesera')->assertOk()->assertSee('VERIFIED BRAND')->assertSee('Customer reviews')
            ->assertSee('Eyesera Official Store')->assertSee('Real words about Eyesera.');

        $this->get('/brands/no-such-brand')->assertNotFound();
    }

    public function test_stores_page_lists_real_sellers_only_and_checkout_loads(): void
    {
        $this->product(['name' => 'Partner Dome Camera', 'seller' => 'Rewa Tech Traders']);
        $this->product();

        $this->get('/stores')->assertOk()->assertSee('Rewa Tech Traders')->assertSee('href="'.route('store.page', 'rewa-tech-traders').'"', false)
            ->assertDontSee('Gupta Mobile Point');
        config(['marketplace.sample' => true]);
        $this->get('/stores')->assertSee('Gupta Mobile Point');
        $this->get('/checkout')->assertOk()->assertSee('Send order on WhatsApp')->assertSee('"seller":"Rewa Tech Traders"', false);
    }

    public function test_product_page_shows_seller_and_brand_link(): void
    {
        $own = $this->product(['brand' => 'Eyesera']);
        $other = $this->product(['name' => 'Partner Dome Camera', 'seller' => 'Rewa Tech Traders']);

        $this->get("/products/{$own->slug}")->assertOk()
            ->assertSee('Sold by')->assertSee(config('site.name'))->assertSee('Verified')
            ->assertSee('href="'.route('brand', 'eyesera').'"', false);
        $this->get("/products/{$other->slug}")->assertOk()->assertSee('Rewa Tech Traders')->assertDontSee('Verified ·');
    }

    public function test_tampered_query_strings_do_not_crash(): void
    {
        $this->product();

        foreach ([
            '/category/security?type[][]=x', '/category/security?brand[][]=x', '/category/security?price[][]=1',
            '/category/security?sort[]=low', '/category/security?per[]=12&page[]=2&view[]=list',
            '/track?order[]=1&phone=1', '/track?order=1&phone[]=1', '/shop?q[]=x', '/login?tab[]=x&dealer[]=1',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_checkout_saves_order_with_database_prices(): void
    {
        $product = $this->product(['price' => 1450]);

        $response = $this->postJson('/checkout/order', [
            'name' => 'Ravi Kumar',
            'phone' => '+91 98765 43210',
            'method' => 'pickup',
            'lines' => [['slug' => $product->slug, 'qty' => 2, 'price' => 1]],
        ]);

        $order = Order::with('items')->sole();
        $response->assertJson(['ok' => true, 'orderNo' => $order->number()]);
        $this->assertSame('9876543210', $order->phone);
        $this->assertSame(2900, $order->subtotal);
        $this->assertSame(1450, $order->items[0]->unit_price);
    }

    public function test_checkout_rejects_out_of_stock_items(): void
    {
        $product = $this->product(['in_stock' => false]);

        $this->postJson('/checkout/order', [
            'name' => 'Ravi', 'phone' => '9876543210', 'method' => 'pickup',
            'lines' => [['slug' => $product->slug, 'qty' => 1]],
        ])->assertJson(['ok' => false]);
        $this->assertSame(0, Order::count());
    }

    public function test_track_shows_order_only_with_matching_phone(): void
    {
        $order = $this->order(['phone' => '9876543210', 'status' => 'confirmed']);

        $this->get('/track?order=KE'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT).'&phone=+91 98765 43210')
            ->assertOk()->assertSee($order->number())->assertSee(Order::STATUS_TEXT['confirmed']);

        $this->get("/track?order={$order->id}&phone=9123456789")
            ->assertOk()->assertDontSee($order->customer_name)->assertSee('We could not find that order');
    }

    public function test_fresh_install_seeds_products_with_hsn_codes(): void
    {
        $this->seed();

        $this->assertSame(46, \App\Models\Product::count());
        $this->assertSame(14, \App\Models\Product::where('category', 'mobile')->count());
        $this->assertSame(0, \App\Models\Product::whereNull('hsn')->count());
        $this->assertSame('8525', \App\Models\Product::where('category', 'cameras')->value('hsn'));
        // Mobile items carry their own HSN code and MRP.
        $earbuds = \App\Models\Product::where('slug', 'boat-airdopes-141-tws-earbuds')->first();
        $this->assertSame('8518', $earbuds->hsn);
        $this->assertEquals(4490, $earbuds->mrp);
        $this->assertSame('8544', \App\Models\Product::where('slug', 'boat-type-c-fast-charging-cable')->value('hsn'));

        // Running it again adds nothing.
        $this->seed();
        $this->assertSame(46, \App\Models\Product::count());
    }

    public function test_marketplace_home_shows_real_products_and_no_sample_data(): void
    {
        config(['marketplace.sample' => false]);
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('One platform for brands, dealers and customers')
            ->assertSee('Shop by category')
            ->assertSee('Compare sellers')
            ->assertSee('/products/eyesera-5mp-ip-dome-camera/sellers', false)
            ->assertDontSee('5,600+')
            ->assertDontSee('sellers near you');
    }

    public function test_compare_sellers_lists_sample_dealers_only_in_sample_mode(): void
    {
        $this->seed();
        $url = '/products/eyesera-5mp-ip-dome-camera/sellers';

        config(['marketplace.sample' => false]);
        $this->get($url)->assertOk()->assertSee('Choose a seller')->assertSee(config('site.name'))
            ->assertDontSee('Gupta Mobile Point')->assertDontSee('ratings');

        config(['marketplace.sample' => true]);
        $this->get($url)->assertOk()->assertSee('Gupta Mobile Point')->assertSee('4 sellers');

        $this->get('/products/no-such-product/sellers')->assertNotFound();
    }

    public function test_dealer_store_page_shows_that_sellers_products(): void
    {
        config(['marketplace.sample' => false]);
        $this->seed();

        $this->get('/stores/'.make_slug(config('site.name')))
            ->assertOk()->assertSee(config('site.name'))->assertSee('VERIFIED DEALER STORE')
            ->assertSee('Add to cart')->assertDontSee('412 reviews');
        $this->get('/stores/no-such-seller')->assertNotFound();
    }

    public function test_every_public_page_uses_the_marketplace_header(): void
    {
        $product = $this->product();

        foreach (['/shop', "/products/{$product->slug}", '/track', '/contact', '/services', '/kit-builder', '/dealer-registration'] as $url) {
            $this->get($url)->assertOk()->assertSee('class="lo-header"', false)->assertSee('class="lo-classic"', false);
        }
        $this->get('/no-such-page')->assertNotFound()->assertSee('class="lo-header"', false);
        $this->get('/services')->assertSee('id="plans"', false);
    }

    public function test_services_page_shows_categories_plans_and_booking_form(): void
    {
        $this->get('/services')
            ->assertOk()
            ->assertSee('Our Services')
            ->assertSee('Services by Category')
            ->assertSee('Book Free Site Visit')
            ->assertSee('How It Works')
            ->assertSee('AMC &amp; Maintenance Plans', false)
            ->assertSee('CCTV Business AMC')
            ->assertSee('Most Popular')
            ->assertSee('Book a Service or Site Visit')
            ->assertSee('serviceBooking(', false);
    }

    public function test_temporary_address_is_hidden_from_search_engines(): void
    {
        config(['site.hide_from_search' => true]);

        $this->get('/robots.txt')->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:');
        $this->get('/')->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_robots_hides_private_pages(): void
    {
        $this->get('/robots.txt')->assertSee('Disallow: /track')->assertSee('Disallow: /admin')->assertSee('Disallow: /account');
    }
}
