{{-- A customer's or dealer's orders. Needs $orders, $box, $statusStyles. --}}
<ul class="mt-4 space-y-3">
    @foreach ($orders as $order)
        <li class="{{ $box }} p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="flex items-center gap-2 font-mono font-bold">
                        {{ $order->number() }}
                        @if ($order->channel === 'dealer')
                            <span class="rounded bg-ink px-1.5 py-0.5 font-sans text-[0.65rem] font-bold uppercase tracking-wide text-signal">Dealer order</span>
                        @endif
                    </p>
                    <p class="text-sm text-muted">{{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }} · {{ \App\Models\Order::METHOD_LABELS[$order->method] ?? $order->method }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-bold capitalize {{ $statusStyles[$order->status] ?? 'bg-line' }}">{{ $order->status }}</span>
            </div>
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3"><span>{{ $item->qty }} × {{ $item->product_name }}</span><span class="shrink-0 font-mono">{{ format_price($item->unit_price * $item->qty) }}</span></li>
                @endforeach
            </ul>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                <p class="text-sm text-muted">{{ \App\Models\Order::STATUS_TEXT[$order->status] ?? '' }}</p>
                <p class="font-mono text-lg font-bold text-ink-3">{{ format_price($order->subtotal) }}</p>
            </div>
        </li>
    @endforeach
</ul>
