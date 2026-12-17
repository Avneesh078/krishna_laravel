<?php

namespace Tests\Feature;

use App\Models\DealerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DealerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(DealerApplication::DOCUMENT_DISK);
    }

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'categories' => ['cctv', 'mobile'],
            'volume' => ['cctv' => '₹50k – ₹2L / month', 'mobile' => 'Under ₹50k / month'],
            'business_name' => 'Sharma Electronics',
            'owner_name' => 'Ravi Sharma',
            'business_type' => 'Retailer',
            'gstin' => '23abcde1234f1z5',
            'mobile' => '+91 98765 43210',
            'whatsapp' => '',
            'email' => 'ravi@example.com',
            'city' => 'Rewa',
            'address' => 'Shop 4, Main Market, Rewa 486001',
            'terms' => '1',
        ], $overrides);
    }

    public function test_page_loads_and_is_linked(): void
    {
        $this->get('/dealer-registration')
            ->assertOk()
            ->assertSee('Dealer Registration')
            ->assertSee('Which categories do you want to deal in?')
            ->assertSee('Why Partner With Us?');
        $this->get('/')->assertSee('/dealer-registration', false);
        $this->get('/sitemap.xml')->assertSee('/dealer-registration', false);
    }

    public function test_application_is_saved_with_documents(): void
    {
        $response = $this->post('/dealer-registration', $this->valid([
            'gst_doc' => UploadedFile::fake()->create('gst.pdf', 300, 'application/pdf'),
            'shop_photo' => UploadedFile::fake()->image('shop.jpg', 800, 600),
        ]));

        $response->assertRedirect('/dealer-registration')->assertSessionHasNoErrors();
        $application = DealerApplication::sole();
        $this->assertSame('9876543210', $application->mobile);
        $this->assertNull($application->whatsapp);
        $this->assertSame('23ABCDE1234F1Z5', $application->gstin);
        $this->assertSame('new', $application->status);
        $this->assertSame([
            ['key' => 'cctv', 'volume' => '₹50k – ₹2L / month'],
            ['key' => 'mobile', 'volume' => 'Under ₹50k / month'],
        ], $application->categories);
        Storage::disk(DealerApplication::DOCUMENT_DISK)->assertExists($application->gst_doc);
        Storage::disk(DealerApplication::DOCUMENT_DISK)->assertExists($application->shop_photo);
        $this->assertStringStartsWith('dealer-docs/', $application->gst_doc);

        $this->followRedirects($response)->assertSee('Application received')->assertSee($application->number());
    }

    public function test_documents_are_optional(): void
    {
        $this->post('/dealer-registration', $this->valid(['gstin' => '']))->assertSessionHasNoErrors();
        $this->assertNull(DealerApplication::sole()->gst_doc);
    }

    public function test_validation_errors(): void
    {
        $this->post('/dealer-registration', $this->valid(['categories' => [], 'terms' => '']))
            ->assertSessionHasErrors(['categories', 'terms']);
        $this->post('/dealer-registration', $this->valid(['gstin' => 'NOTAGST', 'mobile' => '12345', 'categories' => ['tv']]))
            ->assertSessionHasErrors(['gstin', 'mobile', 'categories.0']);
        // Wrong file types and sizes are refused.
        $this->post('/dealer-registration', $this->valid([
            'gst_doc' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            'shop_photo' => UploadedFile::fake()->image('big.jpg')->size(6000),
        ]))->assertSessionHasErrors(['gst_doc', 'shop_photo']);
        $this->assertSame(0, DealerApplication::count());
        $this->assertSame([], Storage::disk(DealerApplication::DOCUMENT_DISK)->allFiles());
    }

    public function test_one_open_application_per_mobile(): void
    {
        $this->post('/dealer-registration', $this->valid())->assertSessionHasNoErrors();
        $this->post('/dealer-registration', $this->valid(['mobile' => '9876543210']))->assertSessionHasErrors('mobile');
        $this->assertSame(1, DealerApplication::count());

        // After a decision, the same shop can apply again.
        DealerApplication::query()->update(['status' => 'rejected']);
        $this->post('/dealer-registration', $this->valid())->assertSessionHasNoErrors();
        $this->assertSame(2, DealerApplication::count());
    }

    public function test_tampered_form_does_not_crash(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach (['categories' => 'cctv', 'volume' => 'x', 'business_name' => ['x'], 'mobile' => ['9876543210'], 'gstin' => ['x'], 'email' => ['a'], 'terms' => ['1']] as $key => $value) {
            $this->post('/dealer-registration', $this->valid([$key => $value]))->assertStatus(302);
        }
        $this->post('/dealer-registration', ['categories' => [['cctv']], 'volume' => ['cctv' => ['x']]])->assertStatus(302);
        $this->assertSame(0, DealerApplication::count());
    }

    public function test_browsing_other_pages_does_not_use_up_the_form_limit(): void
    {
        foreach (range(1, 8) as $try) {
            $this->get('/track')->assertOk();
        }

        $this->post('/dealer-registration', [])->assertSessionHasErrors('business_name');
    }

    public function test_sending_is_rate_limited(): void
    {
        foreach (range(1, 6) as $try) {
            $this->post('/dealer-registration', [])->assertStatus(302);
        }
        $this->post('/dealer-registration', [])->assertStatus(429);
    }

    public function test_admin_reviews_applications(): void
    {
        $this->post('/dealer-registration', $this->valid([
            'gst_doc' => UploadedFile::fake()->create('gst.pdf', 100, 'application/pdf'),
        ]));
        $application = DealerApplication::sole();

        // Admin only.
        foreach (['/admin/dealers', "/admin/dealers/{$application->id}", "/admin/dealers/{$application->id}/documents/gst_doc"] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }

        $admin = $this->withSession(['admin' => true]);
        $admin->get('/admin/dealers')->assertOk()->assertSee('Sharma Electronics')->assertSee($application->number());
        $admin->get('/admin/dealers?q=98765')->assertOk()->assertSee('Sharma Electronics');
        $admin->get('/admin/dealers?status=approved')->assertOk()->assertDontSee('Sharma Electronics');
        $admin->get('/admin/dealers?status[]=x&q[]=y')->assertOk();
        $admin->get("/admin/dealers/{$application->id}")->assertOk()->assertSee('23ABCDE1234F1Z5')->assertSee('Not attached');

        $download = $admin->get("/admin/dealers/{$application->id}/documents/gst_doc");
        $download->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));
        $admin->get("/admin/dealers/{$application->id}/documents/shop_photo")->assertNotFound();
        $admin->get("/admin/dealers/{$application->id}/documents/password")->assertNotFound();

        $admin->post("/admin/dealers/{$application->id}", ['status' => 'approved', 'admin_note' => 'Price list sent'])->assertRedirect();
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertSame('Price list sent', $application->fresh()->admin_note);
        $admin->post("/admin/dealers/{$application->id}", ['status' => 'hacked'])->assertSessionHasErrors('status');
        $admin->post("/admin/dealers/{$application->id}", ['status' => ['x']])->assertSessionHasErrors('status');
    }
}
