@props(['product', 'eager' => false, 'badge' => null])
@php($off = $product->discount())
<article class="group relative flex h-full flex-col overflow-hidden rounded-xl border border-line bg-white shadow-[0_1px_2px_rgb(7_27_63/0.05)] transition-[border-color,box-shadow,transform] hover:-translate-y-0.5 hover:border-ink/40 hover:shadow-lg hover:shadow-ink/10">
    <div class="relative aspect-square overflow-hidden bg-white">
        <img src="{{ $product->image() }}" alt="{{ $product->name }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
            class="absolute inset-0 h-full w-full object-contain p-4 transition-transform duration-300 group-hover:scale-105">
        @if ($badge)
            <span class="absolute left-2.5 top-2.5 rounded-md bg-[#1d4ed8] px-2 py-1 text-[0.68rem] font-bold text-white">{{ $badge }}</span>
        @elseif ($off >= 20)
            <span class="absolute left-2.5 top-2.5 rounded-md bg-wa px-2 py-1 text-[0.68rem] font-bold text-white">Best deal</span>
        @endif
        @if ($product->connection_type)
            <span class="absolute right-2.5 top-2.5 rounded-md bg-ink px-2 py-1 text-[0.68rem] font-bold uppercase tracking-wide text-signal">{{ $product->connection_type }}</span>
        @endif
        @if (! $product->in_stock)
            <span class="absolute inset-x-0 bottom-0 bg-ink/85 py-1.5 text-center text-sm font-semibold text-white">Out of stock</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col border-t border-line p-3.5">
        <h3 class="line-clamp-2 min-h-[2.6em] text-[0.95rem] font-bold leading-[1.3]">
            <a href="/products/{{ $product->slug }}" class="after:absolute after:inset-0 after:content-['']">{{ $product->name }}</a>
        </h3>
        <p class="mt-1 text-[0.8rem] text-muted">{{ $product->brand }}</p>
        <div class="mt-auto pt-2.5">
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="font-mono text-[1.1rem] font-bold">{{ format_price($product->price) }}</span>
                @if ($off > 0)
                    <s class="font-mono text-xs text-muted"><span class="sr-only">MRP </span>{{ format_price($product->mrp) }}</s>
                    <span class="rounded bg-rec px-1.5 py-0.5 text-[0.68rem] font-bold uppercase text-white">{{ $off }}% off</span>
                @endif
            </p>
            @if ($product->in_stock)
                <button type="button" x-data @click="$store.cart.add(@js($product->slug), 1)" aria-label="Add {{ $product->name }} to cart"
                    class="relative z-10 mt-3 flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-signal text-sm font-bold text-ink transition-colors hover:bg-signal-deep">
                    <x-icon name="cart" :size="17" /> Add to cart
                </button>
            @else
                <span class="mt-3 flex h-10 w-full items-center justify-center rounded-lg bg-paper text-sm font-semibold text-muted">Out of stock</span>
            @endif
        </div>
    </div>
</article>
