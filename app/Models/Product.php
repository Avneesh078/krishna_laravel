<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A product in the store. images, highlights and specs are JSON columns:
 * images ["/catalog/x.jpg", "/media/y.webp"], highlights ["..."], specs [["Label", "Value"], ...].
 */
class Product extends Model
{
    protected $guarded = ['id'];

    protected $attributes = [
        'images' => '[]',
        'highlights' => '[]',
        'specs' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'mrp' => 'integer',
            'dealer_price' => 'integer',
            'images' => 'array',
            'highlights' => 'array',
            'specs' => 'array',
            'featured' => 'boolean',
            'in_stock' => 'boolean',
            'listed' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Products the store shows, in display order. */
    public function scopeInStore(Builder $query): Builder
    {
        return $query->where('listed', true)->orderBy('sort_order')->orderBy('id');
    }

    public function image(): string
    {
        return image_path($this->images[0] ?? null);
    }

    /** Who sells this product: its own seller, else the store. */
    public function sellerName(): string
    {
        return $this->seller ?: config('site.name');
    }

    /** What an approved dealer pays: the dealer price (never above the store price), or the store price when none is set. */
    public function dealerPrice(): int
    {
        return $this->dealer_price ? min($this->dealer_price, $this->price) : $this->price;
    }

    public function discount(): int
    {
        return discount_percent($this->price, $this->mrp);
    }

    /** The few fields the browser needs for the cart and kit builder. */
    public function toCartJson(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'price' => $this->price,
            'inStock' => $this->in_stock,
            'image' => $this->image(),
            'seller' => $this->sellerName(),
        ];
    }
}
