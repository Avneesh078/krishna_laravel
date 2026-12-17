<?php

namespace App\Models;

use App\Services\GstStates;
use App\Services\InvoiceMath;
use App\Support\WaMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A GST tax invoice made in admin. Money columns are paise. The number (KE/2026-27/0001) is
 * given once and never reused; a wrong invoice is cancelled, not deleted.
 */
class Invoice extends Model
{
    public const PAYMENT_MODES = ['Cash', 'UPI', 'Card', 'Bank', 'Credit'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'prices_include_tax' => 'boolean',
            'seq' => 'integer',
            'taxable' => 'integer',
            'cgst' => 'integer',
            'sgst' => 'integer',
            'igst' => 'integer',
            'round_off' => 'integer',
            'total' => 'integer',
            'received' => 'integer',
            'previous_balance' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function numberFor(string $fy, int $seq): string
    {
        return config('site.business.invoice_prefix').'/'.$fy.'/'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function sameState(): bool
    {
        return $this->place_of_supply === config('site.business.state_code');
    }

    /** Amount still due on this invoice. */
    public function balance(): int
    {
        return max(0, $this->total - $this->received);
    }

    /** What the customer owes in all, counting the earlier balance written on this invoice. */
    public function currentBalance(): int
    {
        return $this->previous_balance + $this->balance();
    }

    public function placeOfSupplyLabel(): string
    {
        return GstStates::label($this->place_of_supply);
    }

    /** Tax grouped by rate, worked out again from the saved lines (same figures as when saved). */
    public function taxByRate(): array
    {
        return InvoiceMath::totals(
            $this->items->map(fn (InvoiceItem $item) => ['price' => $item->price, 'qty' => $item->qty, 'gst_rate' => $item->gst_rate])->all(),
            $this->prices_include_tax,
            $this->sameState(),
        )['rates'];
    }

    /** upi://pay link with the amount due filled in, or null when no UPI ID is set. */
    public function upiLink(): ?string
    {
        $upi = config('site.business.upi_id');
        $due = $this->balance();
        if (! $upi || $due <= 0 || $this->status === 'cancelled') {
            return null;
        }

        return 'upi://pay?'.http_build_query([
            'pa' => $upi,
            'pn' => config('site.business.upi_name') ?: config('site.business.legal_name'),
            'am' => number_format($due / 100, 2, '.', ''),
            'cu' => 'INR',
            'tn' => 'Invoice '.$this->number,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** The formatted WhatsApp message that sends this invoice to the customer. */
    public function shareMessage(): WaMessage
    {
        $qty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        $upi = config('site.business.upi_id');

        return WaMessage::make('🧾', 'Tax invoice · '.$this->number)
            ->toCustomer($this->bill_name)
            ->intro('Thank you for your purchase! Here is your invoice from *'.config('site.business.legal_name').'*.')
            ->section('🧾 Invoice', [
                'Invoice no.' => $this->number,
                'Date' => $this->invoice_date->format('d M Y'),
                'Total' => '*'.format_money($this->total).'*',
                'Paid' => $this->received > 0 ? format_money($this->received) : null,
                'Balance due' => $this->balance() > 0 ? '*'.format_money($this->balance()).'*' : null,
            ])
            ->section('🛒 Items', $this->items->map(fn (InvoiceItem $item) => $qty($item->qty)." × {$item->description}")->all())
            ->line($this->balance() > 0 && $upi ? "💳 *Pay by UPI:* {$upi}" : ($this->balance() <= 0 ? '✅ *Fully paid.* Thank you!' : null))
            ->line('Please keep this invoice for warranty and service. 🙏');
    }
}
