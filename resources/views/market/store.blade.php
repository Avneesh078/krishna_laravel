{{-- P3: a dealer's store, as a customer sees it. --}}
@extends('layouts.market', ['tab' => 'stores'])

@section('title', $seller)

@section('content')
    @php
        $own = $seller === config('site.name');
        $sample = $market->sample();
        $phone = config('site.phones')[1];
        $names = ['cctv' => 'Security Accessories', 'mobile' => 'Mobile Accessories', 'computer' => 'Computer Accessories', 'other' => 'Other'];
        $items = $products->values()->map(fn ($product, $i) => [
            'i' => $i, 'cat' => $market->type($product)['key'], 'brand' => $product->brand ?? '', 'price' => $product->price, 'id' => $product->id,
        ]);
        $categories = $items->countBy('cat')->sortKeysUsing(fn ($a, $b) => array_search($a, array_keys($names)) <=> array_search($b, array_keys($names)));
        $brands = $products->pluck('brand')->filter()->unique()->sort()->values();
        $rank = [
            'low' => $items->sortBy('price')->pluck('i')->values()->flip(),
            'new' => $items->sortByDesc('id')->pluck('i')->values()->flip(),
        ];
        $initials = collect(explode(' ', $seller))->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->implode('');
        $sells = $categories->keys()->map(fn ($key) => ['cctv' => 'CCTV', 'mobile' => 'Mobile', 'computer' => 'Computer', 'other' => 'other'][$key])->join(', ', ' and ');
    @endphp

    <section class="lo-storehead">
        <div class="lo-container">
            <div class="lo-avatar big">{{ $initials }}</div>
            <div class="lo-grow">
                <span class="lo-badge">{{ $own ? 'VERIFIED DEALER STORE' : 'DEALER STORE' }}</span>
                <h1>{{ $seller }}</h1>
                <div class="lo-small info">
                    <x-icon name="pin" :size="15" />
                    {{ $own ? config('site.address.line1').', '.config('site.city').' (M.P.)' : config('site.city').' (M.P.)' }}
                    @if ($sample) · ★ 4.6 (412 reviews) · Open 10 AM – 8 PM @endif
                    · Sells {{ $sells }} accessories
                </div>
            </div>
            <div class="lo-row">
                <button type="button" class="lo-btn" :aria-pressed="on" x-text="on ? 'Following ✓' : 'Follow store'" @click="toggle()"
                    x-data="{
                        key: 'follow:' + @js(make_slug($seller)),
                        on: false,
                        init() { try { this.on = localStorage.getItem(this.key) === '1' } catch {} },
                        toggle() { this.on = ! this.on; try { localStorage.setItem(this.key, this.on ? '1' : '0') } catch {} },
                    }">Follow store</button>
                @if ($own)
                    <a href="tel:{{ $phone['tel'] }}" class="lo-btn lo-btn-ghost amber">Call store</a>
                @endif
            </div>
        </div>
    </section>

    <div class="lo-container lo-page sm-top"
        x-data="{
            items: @js($items),
            cats: @js($categories->keys()),
            brands: [],
            min: '',
            max: '',
            sort: 'popular',
            filtersOpen: false,
            shows(i) {
                const p = this.items[i];
                return this.cats.includes(p.cat)
                    && (! this.brands.length || this.brands.includes(p.brand))
                    && (this.min === '' || p.price >= Number(this.min))
                    && (this.max === '' || p.price <= Number(this.max));
            },
            get count() { return this.items.filter((p) => this.shows(p.i)).length; },
        }">
        <div class="lo-listing">
            <aside>
                <button type="button" class="lo-tab lo-filtertoggle" @click="filtersOpen = ! filtersOpen" :aria-expanded="filtersOpen" x-text="filtersOpen ? 'Hide filters' : 'Filters'">Filters</button>
                <div class="lo-card lo-filters" :class="filtersOpen && 'open'">
                    <h3>Categories</h3>
                    @foreach ($categories as $key => $count)
                        <label><input type="checkbox" value="{{ $key }}" x-model="cats" checked> {{ $names[$key] }} ({{ $count }})</label>
                    @endforeach
                    @if ($brands->isNotEmpty())
                        <h3>Brands in this store</h3>
                        @foreach ($brands as $brand)
                            <label><input type="checkbox" value="{{ $brand }}" x-model="brands"> {{ $brand }}</label>
                        @endforeach
                    @endif
                    <h3>Price</h3>
                    <div class="price">
                        <input type="number" min="0" x-model="min" placeholder="₹ Min" aria-label="Minimum price">
                        <input type="number" min="0" x-model="max" placeholder="₹ Max" aria-label="Maximum price">
                    </div>
                </div>
                <div class="lo-note">Prices in this store are set by {{ $seller }}. You pay the store directly. The store packs and delivers your order.</div>
            </aside>

            <div>
                <div class="lo-row lo-between lo-listhead">
                    <b aria-live="polite"><span x-text="count">{{ $products->count() }}</span> products</b>
                    <div class="lo-row lo-tabs">
                        @foreach (['popular' => 'Popular', 'low' => 'Price low–high', 'new' => 'New'] as $key => $label)
                            <button type="button" class="lo-tab {{ $key === 'popular' ? 'on' : '' }}" :class="{ on: sort === '{{ $key }}' }" @click="sort = '{{ $key }}'">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="lo-pgrid">
                    @foreach ($products as $i => $product)
                        <div class="lo-cell" x-show="shows({{ $i }})"
                            :style="{ order: { popular: {{ $i }}, low: {{ $rank['low'][$i] }}, new: {{ $rank['new'][$i] }} }[sort] }">
                            @include('market.card', ['product' => $product, 'mode' => 'cart'])
                        </div>
                    @endforeach
                </div>
                <p class="lo-empty" x-cloak x-show="count === 0">No products match these filters.</p>
            </div>
        </div>
    </div>
@endsection
