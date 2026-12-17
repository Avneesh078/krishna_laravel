<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line of an invoice. price, taxable and tax are paise. */
class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'gst_rate' => 'float', 'price' => 'integer', 'taxable' => 'integer', 'tax' => 'integer'];
    }

    /** Value before tax for one unit, as printed in the Rate column. */
    public function unitRate(): int
    {
        return $this->qty > 0 ? (int) round($this->taxable / $this->qty) : 0;
    }

    /** "2" for 2.00, "2.5" for 2.50. */
    public function qtyLabel(): string
    {
        return rtrim(rtrim(number_format($this->qty, 2, '.', ''), '0'), '.');
    }
}
