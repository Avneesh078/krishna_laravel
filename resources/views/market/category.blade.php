{{--
  P6, P7, P8: one category (Security, Mobile or Computer Accessories).
  Filtering, sorting and pages come from StoreController::speciality.
--}}
@extends('layouts.market', ['tab' => $speciality->key])

@section('title', $speciality->title.' in '.config('site.city'))
@section('description', $speciality->text)

@php
    $active = fn (string $group, string $value) => in_array($value, $filters[$group], true);
    $filtered = array_filter($filters, fn ($value) => $value !== [] && $value !== null) !== [];
    $brandCounts = $speciality->products->countBy('brand');
    $sellers = $speciality->products->map->sellerName()->unique()->count();
    $tabs = ['featured' => 'Popular', 'low' => 'Price low–high', 'high' => 'Price high–low', 'new' => 'New'];
    $url = fn (array $changes) => request()->fullUrlWithQuery($changes + ['page' => null]);
@endphp

@section('content')
    <section class="lo-cathero {{ $speciality->key }}">
        <div class="lo-container">
            <div>
                <nav class="lo-small crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / {{ $speciality->title }}</nav>
                <h1>{{ $speciality->title }}</h1>
                <p>Compare prices from verified dealers and official brand stores near you. Pay the seller directly.</p>
                <div class="lo-row lo-pills">
                    @foreach ($speciality->types as $type)
                        <a href="{{ $speciality->href }}?type%5B0%5D={{ $type->key }}" @class(['on' => $active('type', $type->key)])>{{ $type->label }}</a>
                    @endforeach
                </div>
            </div>
            <img src="{{ $speciality->banner }}" alt="">
        </div>
    </section>

    <div class="lo-container lo-page sm-top" x-data="{ filtersOpen: false }">
        @if ($speciality->empty)
            <div class="lo-card lo-empty">
                <h2>New stock arriving soon</h2>
                <p>{{ $speciality->text }} Message us for today’s range and prices.</p>
                <a href="{{ wa('range', ['title' => $speciality->title, 'intro' => 'I am looking for *'.$speciality->title.'*. Please share what you have and the prices.']) }}" target="_blank" rel="noreferrer" class="lo-btn">Ask on WhatsApp</a>
            </div>
        @else
        <div class="lo-listing">
            <aside>
                <button type="button" class="lo-tab lo-filtertoggle" @click="filtersOpen = ! filtersOpen" :aria-expanded="filtersOpen" x-text="filtersOpen ? 'Hide filters' : 'Filters'">Filters</button>
                <form method="get" action="{{ $speciality->href }}" class="lo-card lo-filters" :class="filtersOpen && 'open'">
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <h3>Sub-category</h3>
                    @foreach ($speciality->types as $type)
                        <label><input type="checkbox" name="type[]" value="{{ $type->key }}" @checked($active('type', $type->key)) @change="$el.form.requestSubmit()"> {{ $type->label }} ({{ $type->count }})</label>
                    @endforeach
                    @if ($speciality->brands->isNotEmpty())
                        <h3>Brand</h3>
                        @foreach ($speciality->brands as $brand)
                            <label><input type="checkbox" name="brand[]" value="{{ $brand }}" @checked($active('brand', $brand)) @change="$el.form.requestSubmit()"> {{ $brand }} ({{ $brandCounts[$brand] ?? 0 }})</label>
                        @endforeach
                    @endif
                    <h3>Price</h3>
                    <div class="price">
                        <input type="number" name="min" min="0" value="{{ $filters['min'] }}" placeholder="₹ Min" aria-label="Minimum price">
                        <input type="number" name="max" min="0" value="{{ $filters['max'] }}" placeholder="₹ Max" aria-label="Maximum price">
                    </div>
                    <button type="submit" class="lo-btn lo-btn-sm lo-btn-block lo-mt">Apply filters</button>
                    @if ($filtered)
                        <a href="{{ $speciality->href }}" class="clear">Clear all</a>
                    @endif
                </form>
                @if ($side = $speciality->side)
                    <div class="lo-note">
                        <b>{{ $side['title'] }}</b><br>
                        <a href="{{ wa(Str::after($side['href'], 'whatsapp:')) }}" target="_blank" rel="noreferrer">{{ Str::contains($side['button'], 'WhatsApp') ? $side['button'] : $side['button'].' on WhatsApp' }}</a>
                        @if ($speciality->key === 'cctv')
                            · <a href="{{ route('kit-builder') }}">Build your CCTV kit</a>
                        @endif
                    </div>
                @endif
            </aside>

            <div>
                <div class="lo-row lo-between lo-listhead">
                    <b>{{ $page->total() }} {{ Str::plural('product', $page->total()) }} · {{ $sellers }} {{ Str::plural('seller', $sellers) }}</b>
                    <div class="lo-row lo-tabs">
                        @foreach ($tabs as $key => $label)
                            <a href="{{ $url(['sort' => $key]) }}" @class(['lo-tab', 'on' => $sort === $key]) @if ($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>

                @if ($page->isEmpty())
                    <div class="lo-card lo-empty">
                        <p>No products match these filters.</p>
                        <a href="{{ $speciality->href }}" class="lo-btn lo-btn-outline lo-btn-sm">Clear all filters</a>
                    </div>
                @else
                    <div class="lo-pgrid">
                        @foreach ($page as $product)
                            <div class="lo-cell">@include('market.card', ['product' => $product, 'mode' => 'compare'])</div>
                        @endforeach
                    </div>
                    <p class="lo-small lo-muted lo-center">Showing {{ $page->firstItem() }}–{{ $page->lastItem() }} of {{ $page->total() }} products</p>
                @endif

                @if ($page->hasPages())
                    <nav class="lo-pages" aria-label="Pages">
                        @foreach (range(1, $page->lastPage()) as $number)
                            <a href="{{ $page->url($number) }}" @class(['on' => $number === $page->currentPage()]) @if ($number === $page->currentPage()) aria-current="page" @endif>{{ $number }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
        @endif
    </div>
@endsection
