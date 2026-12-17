{{-- P2: one product, compare its sellers. --}}
@extends('layouts.market', ['tab' => $speciality->key ?? null])

@section('title', $product->name.' – compare sellers')

@section('content')
    @php
        $type = $market->type($product);
        $images = array_map('image_path', $product->images ?: [null]);
        $min = $offers->min('price');
        $max = $offers->max('price');
        $features = array_slice($product->highlights, 0, 4) ?: array_map(fn ($spec) => $spec[0].': '.$spec[1], array_slice($product->specs, 0, 4));
        // Position of each offer under each sort, used as the CSS order.
        $rank = fn (string $key) => $offers->sortBy($key)->keys()->flip();
        $ranks = ['nearest' => $rank('km'), 'price' => $rank('price'), 'fast' => $rank('days')];
    @endphp

    <div class="lo-container lo-page sm-top">
        <p class="lo-small lo-muted lo-crumbs">
            <a href="/">Home</a> /
            @if ($speciality)<a href="{{ $speciality->href }}">{{ $speciality->title }}</a> /@endif
            {{ $product->name }}
        </p>

        <div class="lo-product">
            <div class="lo-card lo-gallery" x-data="{ image: @js($images[0]) }">
                <div class="main"><img src="{{ $images[0] }}" :src="image" alt="{{ $product->name }}"></div>
                @if (count($images) > 1)
                    <div class="lo-row thumbs">
                        @foreach ($images as $src)
                            <button type="button" @click="image = @js($src)" :class="image === @js($src) && 'on'" aria-label="Photo {{ $loop->iteration }}">
                                <img src="{{ $src }}" alt="">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <div class="lo-row">
                    <span class="lo-chip {{ $type['key'] }}">{{ $type['label'] }}</span>
                    @if ($product->brand)<span class="lo-small lo-muted">Brand: {{ $product->brand }}</span>@endif
                </div>
                <h1>{{ $product->name }}</h1>
                @if ($rating)
                    <div class="lo-row lo-small">
                        <span class="lo-star">★★★★☆ {{ $rating['stars'] }}</span>
                        <span class="lo-muted">{{ number_format($rating['count']) }} ratings</span>
                    </div>
                @endif
                <div class="lo-row lo-bigprice">
                    <span class="amount">{{ format_price($min) }}@if ($max > $min) – {{ format_price($max) }}@endif</span>
                    @if ($product->mrp > $product->price)<span class="lo-mrp">MRP {{ format_price($product->mrp) }}</span>@endif
                    <span class="lo-badge lo-b-green">{{ $offers->count() }} {{ Str::plural('seller', $offers->count()) }}</span>
                </div>

                @if ($product->brand)
                    <div class="lo-card lo-brandbox">
                        <div class="lo-avatar purple">{{ Str::upper(Str::substr($product->brand, 0, 2)) }}</div>
                        <div class="lo-grow">
                            <b>About the brand: {{ $product->brand }}</b>
                            <span class="lo-small lo-muted">{{ $brandCount }} {{ Str::plural('product', $brandCount) }} on {{ config('marketplace.name') }}</span>
                        </div>
                        <a href="{{ in_array($product->brand, ['Generic', 'Other brands'], true) ? '/shop?brand='.urlencode($product->brand) : route('brand', make_slug($product->brand)) }}" class="lo-btn lo-btn-outline lo-btn-sm">View brand</a>
                    </div>
                @endif

                @if ($features)
                    <h3 class="lo-mt">Key features</h3>
                    <ul class="lo-small lo-features">
                        @foreach ($features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                @endif
                <p class="lo-small lo-mt"><a href="{{ route('product', $product->slug) }}">Full product details →</a></p>
            </div>
        </div>

        <div x-data="{ sort: 'nearest' }">
            <div class="lo-row lo-between lo-sellhead">
                <h2>Choose a seller</h2>
                <div class="lo-row lo-tabs">
                    @foreach (['nearest' => 'Nearest', 'price' => 'Lowest price', 'fast' => 'Fastest delivery'] as $key => $label)
                        <button type="button" class="lo-tab" :class="sort === '{{ $key }}' && 'on'" :aria-pressed="sort === '{{ $key }}'" @click="sort = '{{ $key }}'">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <p class="lo-small lo-muted">Each seller sets their own price. You pay the seller directly and the seller delivers your order. {{ config('marketplace.name') }} tracks the order for you.</p>

            <div class="lo-sellers">
                @foreach ($offers as $i => $offer)
                    <div @class(['lo-seller', 'best' => $offer['real']])
                        :style="{ order: { nearest: {{ $ranks['nearest'][$i] }}, price: {{ $ranks['price'][$i] }}, fast: {{ $ranks['fast'][$i] }} }[sort] }">
                        <div class="who">
                            @if ($offer['slug'])
                                <a href="{{ route('store.page', $offer['slug']) }}"><b>{{ $offer['name'] }}</b></a>
                            @else
                                <b>{{ $offer['name'] }}</b>
                            @endif
                            <span class="lo-badge lo-b-{{ $offer['tone'] }}">{{ $offer['badge'] }}</span>
                            <span class="lo-small lo-muted lo-inline place"><x-icon name="pin" :size="14" /> {{ $offer['place'] }}</span>
                            @if ($offer['real'] && $offers->count() > 1)<span class="lo-badge lo-b-amber">Best for you</span>@endif
                        </div>
                        <div><span class="lo-price">{{ format_price($offer['price']) }}</span><span class="lo-small lo-muted line">incl. GST</span></div>
                        <div class="lo-small"><b class="line">Delivery</b>{{ $offer['delivery'] }}</div>
                        <div class="lo-small"><b class="line">Pay to</b>{{ $offer['name'] }}</div>
                        @if (! $offer['real'])
                            <button type="button" class="lo-btn lo-btn-outline lo-btn-sm" disabled title="Sample seller: ordering opens when this dealer joins">Buy from this seller</button>
                        @elseif ($product->in_stock)
                            <button type="button" x-data @click="$store.cart.add(@js($product->slug), 1)" class="lo-btn lo-btn-sm">Buy from this seller</button>
                        @else
                            <button type="button" class="lo-btn lo-btn-outline lo-btn-sm" disabled>Out of stock</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
