<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Name and price are snapshots, so later catalog edits do not change old orders. */
class OrderItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'qty' => 'integer'];
    }
}
