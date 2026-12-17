<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Managed from /admin/categories. products.category holds the slug. */
class Category extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }
}
