{{--
  One product card. $product, $market. $mode "compare" (home) links to the seller list;
  "cart" (dealer store) adds to the cart.
--}}
@php
    $type = $market->type($product);
    $off = $product->discount();
    $rating = $market->rating($product);
    $href = route('sellers', $product->slug);
    $mode ??= 'compare';
@endphp
<div class="lo-pcard">
    <a href="{{ $href }}" class="img" tabindex="-1" aria-hidden="true">
        <img src="{{ $product->image() }}" alt="" loading="lazy">
    </a>
    <div class="body">
        <div class="lo-row lo-between">
            <span class="lo-chip {{ $type['key'] }}">{{ $type['label'] }}</span>
            <span class="lo-small lo-muted">{{ $product->brand }}</span>
        </div>
        <a href="{{ $href }}" class="name">{{ $product->name }}</a>
        <div>
            @if ($mode === 'compare')<span class="lo-small lo-muted">From</span>@endif
            <span class="lo-price">{{ format_price($mode === 'compare' ? $market->offers($product)->min('price') : $product->price) }}</span>
            @if ($off > 0)
                <span class="lo-mrp">{{ format_price($product->mrp) }}</span>
                @if ($mode === 'compare')<span class="lo-off">{{ $off }}% off</span>@endif
            @endif
        </div>

        @if ($mode === 'compare')
            <div class="lo-row lo-between lo-small meta">
                @php($count = $market->offers($product)->count())
                <span class="lo-muted lo-inline"><x-icon name="store" :size="15" /> {{ $count > 1 ? "$count sellers near you" : 'Sold by '.$product->sellerName() }}</span>
                @if ($rating)<span class="lo-star">★ {{ $rating['stars'] }}</span>@endif
            </div>
            <a href="{{ $href }}" class="lo-btn lo-btn-navy lo-btn-sm lo-btn-block">Compare sellers</a>
        @elseif ($product->in_stock)
            <span class="lo-small lo-stock">In stock{{ $market->sample() ? ' · Delivery tomorrow' : '' }}</span>
            <button type="button" x-data @click="$store.cart.add(@js($product->slug), 1)" class="lo-btn lo-btn-sm lo-btn-block" aria-label="Add {{ $product->name }} to cart">Add to cart</button>
        @else
            <span class="lo-small lo-muted">Out of stock</span>
            <button type="button" class="lo-btn lo-btn-outline lo-btn-sm lo-btn-block" disabled>Out of stock</button>
        @endif
    </div>
</div>
