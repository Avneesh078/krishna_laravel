<?php

namespace App\Services;

/**
 * GST arithmetic for an invoice. All money is in paise (integers), so there are no float sums.
 *
 * - Prices may include GST (shop prices usually do) or exclude it.
 * - Same state as the shop → CGST + SGST, each half the rate; another state → IGST.
 * - Each line's tax is rounded to the paisa, then the grand total is rounded to the rupee and
 *   the difference shown as "Round off".
 *
 * resources/js/app.js (invoiceForm) repeats these formulas for the live preview; the saved
 * figures always come from here.
 */
class InvoiceMath
{
    /**
     * @param  array<int, array{price: int, qty: float|int|string, gst_rate: float|int|string}>  $items
     * @return array{lines: array, taxable: int, cgst: int, sgst: int, igst: int, round_off: int, total: int, rates: array}
     */
    public static function totals(array $items, bool $pricesIncludeTax, bool $sameState): array
    {
        $lines = [];
        $rates = [];
        $sum = ['taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0];

        foreach ($items as $item) {
            $rate = (float) $item['gst_rate'];
            $gross = (int) round($item['price'] * (float) $item['qty']);
            $taxable = $pricesIncludeTax ? (int) round($gross * 100 / (100 + $rate)) : $gross;

            if ($sameState) {
                $half = (int) round($taxable * $rate / 200);
                [$cgst, $sgst, $igst] = [$half, $half, 0];
            } else {
                [$cgst, $sgst, $igst] = [0, 0, (int) round($taxable * $rate / 100)];
            }

            $lines[] = ['taxable' => $taxable, 'tax' => $cgst + $sgst + $igst];
            $sum['taxable'] += $taxable;
            $sum['cgst'] += $cgst;
            $sum['sgst'] += $sgst;
            $sum['igst'] += $igst;

            // Tax by rate, for the summary ("CGST @ 9%") when one invoice mixes rates.
            $key = self::rateKey($rate);
            $rates[$key] ??= ['rate' => $rate, 'taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0];
            $rates[$key]['taxable'] += $taxable;
            $rates[$key]['cgst'] += $cgst;
            $rates[$key]['sgst'] += $sgst;
            $rates[$key]['igst'] += $igst;
        }

        $exact = $sum['taxable'] + $sum['cgst'] + $sum['sgst'] + $sum['igst'];
        $total = (int) (round($exact / 100) * 100);
        ksort($rates, SORT_NUMERIC);

        return [
            'lines' => $lines,
            ...$sum,
            'round_off' => $total - $exact,
            'total' => $total,
            'rates' => array_values($rates),
        ];
    }

    /** "18" for 18.00, "2.5" for 2.50. */
    public static function rateKey(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
    }

    /** "2026-27" for any date from 1 April 2026 to 31 March 2027. */
    public static function financialYear(\DateTimeInterface $date): string
    {
        $year = (int) $date->format('Y');
        $start = (int) $date->format('n') >= 4 ? $year : $year - 1;

        return $start.'-'.substr((string) ($start + 1), -2);
    }
}
