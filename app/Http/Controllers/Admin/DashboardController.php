<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const CHART_DAYS = 14;

    public function __invoke(): View
    {
        $counts = OrderController::countsByStatus();
        $products = [
            'total' => Product::count(),
            'hidden' => Product::where('listed', false)->count(),
            'outOfStock' => Product::where('listed', true)->where('in_stock', false)->count(),
        ];

        return view('admin.dashboard', [
            'cards' => [
                ['label' => 'New orders', 'value' => $counts['new'], 'href' => '/admin/orders?status=new', 'urgent' => $counts['new'] > 0],
                ['label' => 'Confirmed, to deliver', 'value' => $counts['confirmed'], 'href' => '/admin/orders?status=confirmed'],
                ['label' => 'Products in store', 'value' => $products['total'] - $products['hidden'], 'href' => '/admin/products'],
                ['label' => 'Out of stock', 'value' => $products['outOfStock'], 'href' => '/admin/products?show=out', 'urgent' => $products['outOfStock'] > 0],
                ['label' => 'Hidden products', 'value' => $products['hidden'], 'href' => '/admin/products?show=hidden'],
                ['label' => 'Delivered orders', 'value' => $counts['delivered'], 'href' => '/admin/orders?status=delivered'],
            ],
            ...$this->sales(),
            'recent' => Order::with('items')->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get(),
        ]);
    }

    /**
     * Order value by period, a daily chart and the best sellers. Cancelled orders are left out.
     * Days are India days; the database stores UTC.
     */
    private function sales(): array
    {
        $tz = OrderController::TIMEZONE;
        $today = CarbonImmutable::now($tz)->startOfDay();
        $chartStart = $today->subDays(self::CHART_DAYS - 1);
        $monthStart = $today->startOfMonth();
        $since = $chartStart->min($monthStart);

        $orders = Order::where('status', '<>', 'cancelled')
            ->where('created_at', '>=', $since->utc())
            ->get(['id', 'subtotal', 'created_at']);
        $day = fn (Order $order) => $order->created_at->timezone($tz)->format('Y-m-d');
        $byDay = $orders->groupBy($day);

        $total = fn ($from) => $orders->filter(fn ($order) => $order->created_at->gte($from))->sum('subtotal');
        $count = fn ($from) => $orders->filter(fn ($order) => $order->created_at->gte($from))->count();

        $chart = collect(range(0, self::CHART_DAYS - 1))->map(function ($offset) use ($chartStart, $byDay) {
            $date = $chartStart->addDays($offset);
            $dayOrders = $byDay->get($date->format('Y-m-d'), collect());

            return ['date' => $date, 'total' => (int) $dayOrders->sum('subtotal'), 'count' => $dayOrders->count()];
        });

        $bestSellers = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '<>', 'cancelled')
            ->where('orders.created_at', '>=', $today->subDays(89)->utc())
            ->groupBy('order_items.product_slug')
            ->selectRaw('order_items.product_slug, MAX(order_items.product_name) AS product_name, SUM(order_items.qty) AS qty, SUM(order_items.qty * order_items.unit_price) AS value')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        return [
            'sales' => [
                ['label' => 'Today', 'value' => $total($today), 'orders' => $count($today)],
                ['label' => 'Last 7 days', 'value' => $total($today->subDays(6)), 'orders' => $count($today->subDays(6))],
                ['label' => $monthStart->format('F'), 'value' => $total($monthStart), 'orders' => $count($monthStart)],
            ],
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('total')),
            'bestSellers' => $bestSellers,
        ];
    }
}
