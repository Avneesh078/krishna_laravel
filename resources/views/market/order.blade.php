{{-- One order on the account page. $order, $products (by slug), $badges, $date. --}}
@php
    [$status, $tone] = $badges[$order->status] ?? [ucfirst($order->status), 'lo-b-grey'];
    // "Buy again" puts back what the store still has in stock.
    $again = $order->items->filter(fn ($item) => $products->get($item->product_slug)?->in_stock)
        ->map(fn ($item) => [$item->product_slug, $item->qty])->values();
@endphp
<article class="lo-card lo-ordercard">
    <div class="lo-row lo-between">
        <div>
            <b>{{ $order->number() }}</b>
            @if ($order->channel === 'dealer')<span class="lo-badge lo-b-navy">Dealer order</span>@endif
            <span class="lo-small lo-muted placed">{{ $date($order->created_at) }} · {{ \App\Models\Order::METHOD_LABELS[$order->method] ?? $order->method }}</span>
        </div>
        <span class="lo-badge {{ $tone }}">{{ $status }}</span>
    </div>
    <ul>
        @foreach ($order->items as $item)
            <li>
                <img src="{{ $products->get($item->product_slug)?->image() ?? image_path(null) }}" alt="" loading="lazy">
                <span class="lo-grow">{{ $item->qty }} × {{ $item->product_name }}</span>
                <b>{{ format_price($item->unit_price * $item->qty) }}</b>
            </li>
        @endforeach
    </ul>
    <div class="lo-row lo-between foot">
        <span>Total <b>{{ format_price($order->subtotal) }}</b></span>
        <div class="lo-row">
            @if ($again->isNotEmpty() && $order->channel !== 'dealer')
                <button type="button" class="lo-btn lo-btn-outline lo-btn-sm" x-data @click="@js($again).forEach(([slug, qty]) => $store.cart.add(slug, qty))">Buy again</button>
            @endif
            <a href="{{ $order->trackUrl() }}" class="lo-btn lo-btn-navy lo-btn-sm" aria-label="Track order {{ $order->number() }}">Track</a>
        </div>
    </div>
</article>
