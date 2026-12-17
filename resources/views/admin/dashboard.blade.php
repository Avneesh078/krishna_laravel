@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('actions')
    <a href="/admin/products/new" class="btn btn-signal">+ Add product</a>
@endsection

@section('content')
    <ul class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ($cards as $card)
            <li>
                <a href="{{ $card['href'] }}" class="block h-full rounded-xl border bg-white p-4 transition-colors hover:border-ink {{ ($card['urgent'] ?? false) ? 'border-signal-deep' : 'border-line' }}">
                    <span class="block font-mono text-3xl font-semibold">{{ $card['value'] }}</span>
                    <span class="mt-1 block text-sm font-medium text-muted">{{ $card['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Sales: order value of everything except cancelled orders. --}}
    <section class="mt-9">
        <h2 class="display text-2xl">Sales</h2>
        <p class="mt-1 text-sm text-muted">Value of orders placed, not counting cancelled ones.</p>
        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ($sales as $period)
                <li class="rounded-xl border border-line bg-white p-4">
                    <span class="block text-sm font-medium text-muted">{{ $period['label'] }}</span>
                    <span class="mt-1 block font-mono text-2xl font-semibold">{{ format_price($period['value']) }}</span>
                    <span class="block text-sm text-muted">{{ $period['orders'] }} {{ Str::plural('order', $period['orders']) }}</span>
                </li>
            @endforeach
        </ul>

        <div class="mt-3 grid gap-3 lg:grid-cols-[1.6fr_1fr]">
            <figure class="rounded-xl border border-line bg-white p-4">
                <figcaption class="text-sm font-semibold">Order value, last {{ $chart->count() }} days</figcaption>
                <div class="mt-4 flex h-40 items-end gap-[2px] border-b border-line" aria-hidden="true">
                    @foreach ($chart as $day)
                        <div class="group relative flex h-full flex-1 items-end">
                            <span class="block w-full rounded-t {{ $day['total'] > 0 ? 'bg-ink group-hover:bg-ink-3' : '' }}"
                                style="height: {{ $day['total'] > 0 ? max(2, round($day['total'] / $chartMax * 100, 1)) : 0 }}%"></span>
                            <span class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-ink px-2 py-1 text-xs text-white group-hover:block">
                                {{ $day['date']->format('j M') }}: <b class="font-mono">{{ format_price($day['total']) }}</b> · {{ $day['count'] }} {{ Str::plural('order', $day['count']) }}
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1.5 flex justify-between font-mono text-xs text-muted" aria-hidden="true">
                    <span>{{ $chart->first()['date']->format('j M') }}</span>
                    <span>Today</span>
                </div>
                <table class="sr-only">
                    <caption>Order value by day</caption>
                    <thead><tr><th>Day</th><th>Value</th><th>Orders</th></tr></thead>
                    <tbody>
                        @foreach ($chart as $day)
                            <tr><td>{{ $day['date']->format('j M') }}</td><td>{{ format_price($day['total']) }}</td><td>{{ $day['count'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </figure>

            <div class="rounded-xl border border-line bg-white p-4">
                <h3 class="text-sm font-semibold">Best sellers, last 90 days</h3>
                @if ($bestSellers->isEmpty())
                    <p class="mt-4 text-sm text-muted">Nothing sold yet in this period.</p>
                @else
                    <ol class="mt-2 divide-y divide-line text-sm">
                        @foreach ($bestSellers as $item)
                            <li class="flex items-baseline justify-between gap-3 py-2">
                                <span class="min-w-0 truncate" title="{{ $item->product_name }}">{{ $item->product_name }}</span>
                                <span class="shrink-0 font-mono text-muted">{{ (int) $item->qty }} sold</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </section>

    <section class="mt-9">
        <div class="flex items-end justify-between">
            <h2 class="display text-2xl">Latest orders</h2>
            <a href="/admin/orders" class="font-semibold underline decoration-signal decoration-[3px] underline-offset-4">All orders</a>
        </div>
        @if ($recent->isEmpty())
            <p class="mt-4 rounded-xl border border-dashed border-line bg-white p-8 text-center text-muted">No orders yet. They appear here as soon as a customer checks out.</p>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-line bg-white">
                <table class="w-full min-w-[34rem] text-left text-sm">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="px-4 py-3 font-medium">Order</th>
                            <th class="px-4 py-3 font-medium">Customer</th>
                            <th class="px-4 py-3 font-medium">Items</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $order)
                            <tr class="border-b border-line last:border-0">
                                <td class="px-4 py-3"><a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold hover:underline">{{ $order->number() }}</a></td>
                                <td class="px-4 py-3">{{ $order->customer_name }}</td>
                                <td class="px-4 py-3">{{ $order->items->sum('qty') }}</td>
                                <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ format_price($order->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
