<?php

namespace Tests\Feature;

use App\Models\Invoice;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->withSession(['admin' => true]);
    }

    private function form(array $changes = []): array
    {
        return array_replace([
            'invoice_date' => '2026-11-21',
            'payment_mode' => 'Credit',
            'place_of_supply' => '23',
            'prices_include_tax' => '1',
            'bill_name' => 'SHUKLA COMPUTER',
            'bill_gstin' => '23aaaaa1234a1z5',
            'received' => '',
            'previous_balance' => '29,444',
            'items' => [
                ['description' => 'POWER SUPPLY 8CH', 'serial_no' => 'SN123', 'hsn' => '8504', 'qty' => '1', 'unit' => 'Nos', 'price' => '₹315', 'gst_rate' => '18'],
                ['description' => '', 'qty' => '1', 'price' => '', 'gst_rate' => '18'], // empty rows are skipped
            ],
        ], $changes);
    }

    public function test_invoice_pages_need_sign_in(): void
    {
        $this->get('/admin/invoices')->assertRedirect('/admin/login');
        $this->post('/admin/invoices', $this->form())->assertRedirect('/admin/login');
        $this->assertSame(0, Invoice::count());
    }

    public function test_make_and_print_an_invoice(): void
    {
        $this->admin()->get('/admin/invoices/new')->assertOk()->assertSee('New invoice');

        $response = $this->admin()->post('/admin/invoices', $this->form());

        $invoice = Invoice::with('items')->sole();
        $response->assertRedirect(route('admin.invoices.show', $invoice));
        $this->assertSame('KE/2026-27/0001', $invoice->number);
        $this->assertSame('23AAAAA1234A1Z5', $invoice->bill_gstin);
        $this->assertSame(31500, $invoice->total);
        $this->assertSame(26695, $invoice->taxable);
        $this->assertSame(2944400 + 31500, $invoice->currentBalance());
        $this->assertCount(1, $invoice->items);

        $this->admin()->get(route('admin.invoices.show', $invoice))->assertOk()
            ->assertSee('KE/2026-27/0001')->assertSee('23AYIPT6210D1ZP')->assertSee('CGST @ 9%')
            ->assertSee('Three Hundred Fifteen Rupees Only')->assertSee('₹29,759.00')->assertSee('Original for Recipient')
            ->assertSee('BDBL0002510');
    }

    public function test_numbers_run_per_financial_year(): void
    {
        $this->admin()->post('/admin/invoices', $this->form());
        $this->admin()->post('/admin/invoices', $this->form(['invoice_date' => '2027-03-31']));
        $this->admin()->post('/admin/invoices', $this->form(['invoice_date' => '2027-04-01']));

        $this->assertSame(['KE/2026-27/0001', 'KE/2026-27/0002', 'KE/2027-28/0001'], Invoice::orderBy('id')->pluck('number')->all());
    }

    public function test_other_state_customer_pays_igst(): void
    {
        $this->admin()->post('/admin/invoices', $this->form(['place_of_supply' => '09', 'prices_include_tax' => '0']));

        $invoice = Invoice::sole();
        $this->assertSame(0, $invoice->cgst);
        $this->assertSame(5670, $invoice->igst);
        $this->assertSame(37200, $invoice->total);
        $this->admin()->get(route('admin.invoices.show', $invoice))->assertOk()->assertSee('IGST @ 18%')->assertDontSee('CGST @');
    }

    public function test_bad_input_returns_to_the_form(): void
    {
        $this->admin()->from('/admin/invoices/new')->post('/admin/invoices', $this->form(['bill_gstin' => '1234', 'items' => []]))
            ->assertRedirect('/admin/invoices/new')->assertSessionHasErrors(['bill_gstin', 'items']);
        $this->admin()->from('/admin/invoices/new')->post('/admin/invoices', $this->form(['received' => '400']))
            ->assertSessionHasErrors('received');
        $this->assertSame(0, Invoice::count());
    }

    public function test_edit_keeps_number_and_financial_year(): void
    {
        $this->admin()->post('/admin/invoices', $this->form());
        $invoice = Invoice::sole();

        $this->admin()->put(route('admin.invoices.update', $invoice), $this->form(['received' => '315', 'payment_mode' => 'UPI']))
            ->assertRedirect(route('admin.invoices.show', $invoice));
        $invoice->refresh();
        $this->assertSame('KE/2026-27/0001', $invoice->number);
        $this->assertSame(0, $invoice->balance());

        $this->admin()->put(route('admin.invoices.update', $invoice), $this->form(['invoice_date' => '2027-05-01']))
            ->assertSessionHasErrors('invoice_date');
    }

    public function test_cancelled_invoice_keeps_number_and_cannot_change(): void
    {
        $this->admin()->post('/admin/invoices', $this->form());
        $invoice = Invoice::sole();

        $this->admin()->post(route('admin.invoices.cancel', $invoice))->assertRedirect();
        $this->admin()->put(route('admin.invoices.update', $invoice), $this->form(['bill_name' => 'Changed']));
        $this->assertSame('SHUKLA COMPUTER', $invoice->refresh()->bill_name);
        $this->admin()->get(route('admin.invoices.show', $invoice))->assertOk()->assertSee('CANCELLED');

        $csv = $this->admin()->get('/admin/invoices/export?fy=2026-27')->assertOk()->streamedContent();
        $this->assertStringContainsString('KE/2026-27/0001', $csv);
        $this->assertStringContainsString('cancelled', $csv);
    }

    public function test_invoice_from_website_order_uses_product_tax_details(): void
    {
        $product = $this->product(['hsn' => '8525', 'gst_rate' => 18, 'price' => 1450]);
        $order = $this->order([], [[$product->name, 1450, 2]]);
        $order->items()->update(['product_slug' => $product->slug]);

        $this->admin()->get("/admin/orders/{$order->id}")->assertSee('Make tax invoice');
        $this->admin()->get("/admin/invoices/new?order={$order->id}")->assertOk()
            ->assertSee($order->customer_name)->assertSee('8525')->assertSee($product->name);
    }

    public function test_shop_upi_qr_prints_amount_due_and_can_be_turned_off(): void
    {
        $this->admin()->post('/admin/invoices', $this->form(['received' => '15']));
        $invoice = Invoice::sole();

        // The shop's PhonePe UPI ID is the default.
        $this->admin()->get(route('admin.invoices.show', $invoice))->assertOk()
            ->assertSee('7400660023@ybl')->assertSee('Scan to pay ₹300.00')->assertSee('data:image/svg+xml', false);

        // Paid in full: nothing to scan.
        $invoice->update(['received' => $invoice->total]);
        $this->admin()->get(route('admin.invoices.show', $invoice))->assertOk()->assertDontSee('Scan to pay');

        config(['site.business.upi_id' => null]);
        $invoice->update(['received' => 0]);
        $this->admin()->get(route('admin.invoices.show', $invoice))->assertOk()->assertDontSee('Scan to pay')->assertDontSee('UPI ID:');
    }

    public function test_printed_qr_scans_back_to_the_shop_upi_id_and_amount(): void
    {
        $this->admin()->post('/admin/invoices', $this->form(['received' => '15']));
        $link = Invoice::sole()->upiLink();

        // Draw the same link as a PNG and read it back, like a phone camera would.
        $png = (new QRCode(new QROptions(['outputType' => QROutputInterface::GDIMAGE_PNG, 'outputBase64' => false, 'scale' => 6])))->render($link);
        $scanned = (string) (new QRCode)->readFromBlob($png);

        parse_str(parse_url($scanned, PHP_URL_QUERY), $fields);
        $this->assertStringStartsWith('upi://pay?', $scanned);
        $this->assertSame('7400660023@ybl', $fields['pa']);
        $this->assertSame('M/S KRISHNA ENTERPRISES', $fields['pn']);
        $this->assertSame('300.00', $fields['am']);
        $this->assertSame('INR', $fields['cu']);
        $this->assertSame('Invoice KE/2026-27/0001', $fields['tn']);
    }

    public function test_receipt_prints_order(): void
    {
        $order = $this->order(['customer_name' => 'Ravi Kumar'], [['DC Cable', 50, 4]]);

        $this->admin()->get("/admin/orders/{$order->id}/receipt")->assertOk()
            ->assertSee($order->number())->assertSee('4 ')->assertSee('DC Cable')->assertSee('₹200');
    }
}
