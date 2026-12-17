<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\Catalog;
use App\Support\WaMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The dealer panel: an overview, the dealer price list with a bulk order form, and the dealer's
 * orders. Only for approved dealers (middleware "dealer"). Prices always come from the database.
 */
class DealerPanelController extends Controller
{
    public const MAX_QTY = 999;

    public function dashboard(Request $request): View
    {
        $customer = $request->user('customer');
        $orders = $customer->orders();

        return view('dealer.dashboard', [
            'customer' => $customer,
            'application' => $customer->dealerApplication(),
            'orders' => $orders->take(5),
            'stats' => [
                ['label' => 'Open orders', 'value' => $orders->whereIn('status', ['new', 'confirmed'])->count()],
                ['label' => 'Completed orders', 'value' => $orders->where('status', 'delivered')->count()],
                ['label' => 'Products with dealer price', 'value' => Product::where('listed', true)->whereNotNull('dealer_price')->count()],
            ],
        ]);
    }

    public function prices(Request $request, Catalog $catalog): View
    {
        $customer = $request->user('customer');
        $groups = $catalog->specialities()->map(fn ($speciality) => (object) [
            'title' => $speciality->title,
            'icon' => $speciality->icon,
            'products' => $speciality->products->sortBy([['sort_order', 'asc'], ['id', 'asc']])->values(),
        ])->filter(fn ($group) => $group->products->isNotEmpty())->values();

        return view('dealer.prices', [
            'customer' => $customer,
            'application' => $customer->dealerApplication(),
            'groups' => $groups,
            'q' => trim(request_text('q', '')),
        ]);
    }

    public function orders(Request $request): View
    {
        $customer = $request->user('customer');

        return view('dealer.orders', ['customer' => $customer, 'orders' => $customer->orders()]);
    }

    /** A bulk order at dealer prices. It lands in admin → Orders marked "Dealer". */
    public function order(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $application = $customer->dealerApplication();
        $fail = fn (string $message) => back()->withInput()->with('orderError', $message);

        $qtys = [];
        foreach ((array) $request->input('qty', []) as $slug => $qty) {
            // Empty boxes arrive as null (Laravel turns "" into null): not ordered.
            if ($qty === null) {
                continue;
            }
            if (! is_string($slug) || ! (is_string($qty) || is_int($qty))) {
                return $fail('The order form was changed. Please reload the page.');
            }
            $qty = trim((string) $qty);
            if ($qty === '' || $qty === '0') {
                continue;
            }
            if (! ctype_digit($qty) || (int) $qty > self::MAX_QTY) {
                return $fail('Quantities must be whole numbers from 1 to '.self::MAX_QTY.'.');
            }
            $qtys[$slug] = (int) $qty;
        }
        if ($qtys === []) {
            return $fail('Enter a quantity for at least one product.');
        }
        if (count($qtys) > 100) {
            return $fail('Please split this into orders of up to 100 products.');
        }

        $method = in_array($request->input('method'), ['pickup', 'delivery'], true) ? $request->input('method') : null;
        if (! $method) {
            return $fail('Choose pickup from the shop or delivery.');
        }
        $address = mb_substr(trim(request_text('address', '')), 0, 500);
        if ($method === 'delivery' && mb_strlen($address) < 5) {
            return $fail('Enter the delivery address.');
        }
        $note = mb_substr(trim(request_text('note', '')), 0, 500);

        $products = Product::where('listed', true)->whereIn('slug', array_keys($qtys))->get()->keyBy('slug');
        $items = [];
        foreach ($qtys as $slug => $qty) {
            $product = $products->get($slug);
            if (! $product) {
                return $fail('A product in your order is no longer sold. Please reload the page.');
            }
            if (! $product->in_stock) {
                return $fail("{$product->name} is out of stock right now. Remove it and send again.");
            }
            $items[] = ['product_slug' => $slug, 'product_name' => $product->name, 'unit_price' => $product->dealerPrice(), 'qty' => $qty];
        }

        $order = DB::transaction(function () use ($customer, $application, $method, $address, $note, $items) {
            $order = Order::create([
                'customer_name' => mb_substr($application->business_name.' ('.$customer->name.')', 0, 100),
                'phone' => $customer->phone,
                'method' => $method,
                'address' => $method === 'delivery' ? $address : null,
                'note' => $note !== '' ? $note : null,
                'subtotal' => array_sum(array_map(fn ($item) => $item['unit_price'] * $item['qty'], $items)),
                'status' => 'new',
                'channel' => 'dealer',
            ]);
            $order->items()->createMany($items);

            return $order;
        });

        return redirect()->route('dealer.orders')->with('placed', [
            'number' => $order->number(),
            'total' => $order->subtotal,
            'whatsapp' => WaMessage::make('🏢', 'Dealer order '.$order->number())->toShop()
                ->intro('I placed a *dealer order*. Please confirm stock and dispatch.')
                ->section('🏢 Dealer', ['Business' => $application->business_name, 'Dealer no.' => $application->number(), 'Contact' => $customer->name.', +91 '.$customer->phone])
                ->section('🛒 Items', $order->waItems())
                ->section('🧾 Summary', $order->waSummary())
                ->line($note !== '' ? "📝 *Note:* {$note}" : null)
                ->link(route('dealer.orders'))
                ->url(),
        ]);
    }
}
