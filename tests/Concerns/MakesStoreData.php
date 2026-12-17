<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;

/** Small builders for products and orders in feature tests. */
trait MakesStoreData
{
    private int $made = 0;

    protected function product(array $fields = []): Product
    {
        Category::firstOrCreate(['slug' => 'cameras'], ['label' => 'Cameras', 'sort_order' => 10]);
        $n = ++$this->made;

        return Product::create(array_merge([
            'slug' => "test-camera-{$n}",
            'name' => "Test Camera {$n}",
            'brand' => 'Eyesera',
            'category' => 'cameras',
            'price' => 1000,
            'summary' => 'A test camera.',
            'images' => ['/catalog/placeholder.jpg'],
            'listed' => true,
            'in_stock' => true,
        ], $fields));
    }

    protected function order(array $fields = [], array $items = [['Test Camera', 1000, 1]]): Order
    {
        $order = Order::create(array_merge([
            'customer_name' => 'Ravi Kumar',
            'phone' => '9876543210',
            'method' => 'pickup',
            'subtotal' => array_sum(array_map(fn ($item) => $item[1] * $item[2], $items)),
            'status' => 'new',
        ], $fields));
        foreach ($items as [$name, $price, $qty]) {
            $order->items()->create(['product_slug' => make_slug($name), 'product_name' => $name, 'unit_price' => $price, 'qty' => $qty]);
        }

        return $order;
    }
}
