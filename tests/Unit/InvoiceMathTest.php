<?php

namespace Tests\Unit;

use App\Services\InvoiceMath;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class InvoiceMathTest extends TestCase
{
    public function test_gst_inclusive_price_keeps_the_customer_total(): void
    {
        // ₹315 with 18% GST inside: taxable 266.95, tax 48.05 → still ₹315.
        $math = InvoiceMath::totals([['price' => 31500, 'qty' => 1, 'gst_rate' => 18]], true, true);

        $this->assertSame(26695, $math['taxable']);
        $this->assertSame(2403, $math['cgst']);
        $this->assertSame(2403, $math['sgst']);
        $this->assertSame(0, $math['igst']);
        $this->assertSame(31500, $math['total']);
        $this->assertSame(-1, $math['round_off']);
    }

    public function test_gst_added_on_top_and_other_state_uses_igst(): void
    {
        $math = InvoiceMath::totals([
            ['price' => 100000, 'qty' => 2, 'gst_rate' => 18],
            ['price' => 5050, 'qty' => '2.5', 'gst_rate' => 5],
        ], false, false);

        $this->assertSame(200000 + 12625, $math['taxable']);
        $this->assertSame(36000 + 631, $math['igst']);
        $this->assertSame(0, $math['cgst']);
        $this->assertSame(249300, $math['total']);           // 2,49,256 paise rounds to ₹2,493
        $this->assertSame(44, $math['round_off']);
        $this->assertSame([5.0, 18.0], array_column($math['rates'], 'rate'));
    }

    public function test_financial_year_runs_april_to_march(): void
    {
        $this->assertSame('2026-27', InvoiceMath::financialYear(CarbonImmutable::parse('2026-04-01')));
        $this->assertSame('2026-27', InvoiceMath::financialYear(CarbonImmutable::parse('2027-03-31')));
        $this->assertSame('2025-26', InvoiceMath::financialYear(CarbonImmutable::parse('2026-03-31')));
    }

    public function test_amounts_in_indian_words(): void
    {
        require_once __DIR__.'/../../app/helpers.php';

        $this->assertSame('Three Hundred Fifteen Rupees Only', amount_in_words(31500));
        $this->assertSame('One Lakh Twenty Three Thousand Four Hundred Fifty Six Rupees and Fifty Paise Only', amount_in_words(12345650));
        $this->assertSame('One Rupee Only', amount_in_words(100));
        $this->assertSame('₹1,23,456.05', format_money(12345605));
        $this->assertSame('-₹0.44', format_money(-44));
    }
}
