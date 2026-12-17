<?php

namespace Tests\Feature;

use App\Models\DealerApplication;
use App\Support\WaMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class WhatsAppMessageTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    /** The message text inside a wa.me link. */
    private function textOf(string $url): string
    {
        return rawurldecode(explode('?text=', $url, 2)[1]);
    }

    public function test_message_has_heading_greeting_sections_fill_lines_and_link(): void
    {
        $text = WaMessage::make('🛡️', 'Site visit')->toShop()
            ->intro('I want a visit.')
            ->section('📦 Product', ['Name' => 'Dome', 'Empty' => '', 'Address' => "Line 1\nLine 2"])
            ->fill('📝 My details', ['Name'])
            ->link('https://example.test/p')
            ->text();

        $this->assertStringStartsWith("🛡️ *SITE VISIT*\n".WaMessage::RULE, $text);
        $this->assertStringContainsString("Hello LookOn by Krishna Enterprises 👋\nI want a visit.", $text);
        $this->assertStringContainsString("📦 *Product*\n▸ Name: Dome\n▸ Address: Line 1, Line 2", $text);
        $this->assertStringNotContainsString('Empty', $text);
        $this->assertStringContainsString("📝 *My details*\n▸ Name: ", $text);
        $this->assertStringEndsWith("🔗 https://example.test/p\n_Sent from the LookOn by Krishna Enterprises website_", $text);
    }

    public function test_urls_go_to_the_shop_or_to_a_customer_number(): void
    {
        $message = WaMessage::make('💬', 'Hi');

        $this->assertStringStartsWith('https://wa.me/'.config('site.whatsapp').'?text=', $message->url());
        $this->assertStringStartsWith('https://wa.me/919876543210?text=', $message->url('98765 43210'));
    }

    public function test_every_template_builds_and_plain_text_gets_the_general_template(): void
    {
        foreach (array_keys(config('whatsapp.templates')) as $key) {
            $text = $this->textOf(wa($key));
            $this->assertStringContainsString(WaMessage::RULE, $text, $key);
            $this->assertStringContainsString('Hello LookOn by Krishna Enterprises', $text, $key);
        }

        $text = $this->textOf(whatsapp_url('Hello LookOn by Krishna Enterprises, please call me.'));
        $this->assertStringContainsString("👋\nPlease call me.", $text);
        $this->assertStringContainsString('NEW ENQUIRY', $text);
    }

    public function test_product_page_links_carry_the_product_details_and_link(): void
    {
        $product = $this->product(['name' => 'Eyesera Dome', 'price' => 1450, 'mrp' => 2000]);

        $html = $this->get("/products/{$product->slug}")->assertOk()->getContent();

        $this->assertStringContainsString(rawurlencode('▸ Product: Eyesera Dome'), $html);
        $this->assertStringContainsString(rawurlencode('₹1,450 (MRP ₹2,000)'), $html);
        $this->assertStringContainsString(rawurlencode(route('product', $product->slug)), $html);
        // The buy button's text has tokens the browser fills in.
        $this->assertStringContainsString('__QTY__', $html);
    }

    public function test_category_buttons_open_their_templates(): void
    {
        $this->product();

        $this->get('/category/security')->assertOk()->assertSee(rawurlencode('FREE CCTV SITE VISIT'), false);
    }

    public function test_admin_order_messages_list_items_total_and_tracking(): void
    {
        $order = $this->order(['customer_name' => 'Ravi', 'phone' => '9876543210'], [['Dome Camera', 1450, 2]]);

        $messages = $order->fresh()->customerMessages();
        $text = $messages['Confirm order']->text();

        $this->assertStringContainsString('Namaste Ravi 🙏', $text);
        $this->assertStringContainsString('• 2 × Dome Camera: ₹2,900', $text);
        $this->assertStringContainsString('track?order='.$order->number(), $text);
        $this->assertStringStartsWith('https://wa.me/919876543210?text=', $order->whatsappTo($messages['Thank you']));

        $this->withSession(['admin' => true])->get("/admin/orders/{$order->id}")
            ->assertOk()->assertSee('wa.me/919876543210', false);
    }

    public function test_dealer_message_follows_the_application_status(): void
    {
        $application = DealerApplication::create([
            'business_name' => 'Sharma Electronics', 'owner_name' => 'Amit', 'business_type' => 'Retailer',
            'mobile' => '9876501234', 'email' => 'a@example.test', 'city' => 'Rewa', 'address' => 'Main road',
            'categories' => [['key' => 'cctv', 'volume' => null]], 'status' => 'approved',
        ]);

        $this->assertStringContainsString('*approved*', $application->statusMessage(false)->text());
        $this->assertStringContainsString('tab=register', $application->statusMessage(false)->text());

        $application->status = 'rejected';
        $this->assertStringContainsString('not able to approve', $application->statusMessage()->text());
    }
}
