<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Saves an order from the checkout page. Anyone can call it, so every field is checked here and
 * prices come from the database, never from the browser.
 * Replies { ok: true, orderNo } or { ok: false, error, unsaved? }; unsaved means the details were
 * fine but the database was not, so the order should still go to WhatsApp.
 */
class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $clean = fn ($key, $max) => is_string($value = $request->input($key)) ? mb_substr(trim($value), 0, $max) : '';
        $fail = fn ($error) => response()->json(['ok' => false, 'error' => $error]);

        $name = $clean('name', 100);
        $phone = preg_replace('/^(91|0)(?=\d{10}$)/', '', preg_replace('/\D/', '', $clean('phone', 20)));
        $method = $request->input('method');
        $address = $clean('address', 500);
        $note = $clean('note', 500);
        $lines = $request->input('lines');
        $lines = is_array($lines) ? $lines : [];

        if (mb_strlen($name) < 2) {
            return $fail('Please enter your name.');
        }
        if (! preg_match('/^[6-9]\d{9}$/', $phone)) {
            return $fail('Please enter a valid mobile number.');
        }
        if (! in_array($method, Order::METHODS, true)) {
            return $fail('Please choose pickup or delivery.');
        }
        if ($method !== 'pickup' && mb_strlen($address) < 5) {
            return $fail('Please enter your full address.');
        }
        if (count($lines) === 0 || count($lines) > 50) {
            return $fail('Your cart is empty.');
        }

        $merged = [];
        foreach ($lines as $line) {
            $qty = $line['qty'] ?? null;
            $slug = $line['slug'] ?? null;
            if (! is_string($slug) || ! is_int($qty) || $qty < 1 || $qty > 99) {
                return $fail('Your cart has an item we could not recognise. Please refresh.');
            }
            $merged[$slug] = ($merged[$slug] ?? 0) + $qty;
        }

        try {
            // Current prices and stock straight from the database.
            $products = Product::where('listed', true)->whereIn('slug', array_keys($merged))->get()->keyBy('slug');
            $items = [];
            foreach ($merged as $slug => $qty) {
                $product = $products->get($slug);
                if (! $product) {
                    return $fail('An item in your cart is no longer sold. Please refresh the page.');
                }
                if (! $product->in_stock) {
                    return $fail("{$product->name} just went out of stock. Please remove it and try again.");
                }
                $items[] = ['product_slug' => $slug, 'product_name' => $product->name, 'unit_price' => $product->price, 'qty' => $qty];
            }

            $order = DB::transaction(function () use ($name, $phone, $method, $address, $note, $items) {
                $order = Order::create([
                    'customer_name' => $name,
                    'phone' => $phone,
                    'method' => $method,
                    'address' => $method === 'pickup' ? null : $address,
                    'note' => $note !== '' ? $note : null,
                    'subtotal' => array_sum(array_map(fn ($item) => $item['unit_price'] * $item['qty'], $items)),
                    'status' => 'new',
                ]);
                $order->items()->createMany($items);

                return $order;
            });

            return response()->json(['ok' => true, 'orderNo' => $order->number()]);
        } catch (Throwable $error) {
            Log::error('Placing an order failed', ['error' => $error->getMessage()]);

            return response()->json(['ok' => false, 'error' => 'We could not save the order right now.', 'unsaved' => true]);
        }
    }
}
