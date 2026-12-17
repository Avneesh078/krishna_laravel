@extends('layouts.market', ['classic' => true])

@section('title', 'Shop CCTV Cameras & Accessories')
@section('description', 'Eyesera and Dynexa CCTV cameras, SMPS power supplies, PoE switches, cables and computer accessories from LookOn by Krishna Enterprises, Rewa.')

@php
    $products = $catalog->products();
    $categories = $catalog->storeCategories();
    $brands = $products->pluck('brand')->unique()->values();
    $filterData = $products->map(fn ($product) => [
        'slug' => $product->slug,
        'name' => $product->name,
        'brand' => $product->brand,
        'summary' => $product->summary,
        'category' => $product->category,
        'price' => $product->price,
        'cameraType' => $product->camera_type,
        'connection' => $product->connection_type,
    ])->values();
    $sorts = ['featured' => 'Recommended', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name: A to Z'];
    $chip = 'min-h-10 shrink-0 rounded-lg border-[1.5px] px-3.5 text-sm font-semibold transition-colors';
    $chipOn = "'border-ink bg-ink text-white'";
    $chipOff = "'border-line bg-white text-ink hover:border-ink'";
@endphp

@section('content')
    <div class="wrap py-9 lg:py-12" x-data="shopBrowser(@js($filterData))">
        <h1 class="display text-4xl sm:text-5xl">Shop</h1>
        <p class="mb-7 mt-2 text-lg text-muted">Cameras, power, networking and accessories, all in one place.</p>

        <div class="flex flex-col gap-3 md:flex-row">
            <label class="flex flex-1 items-center rounded-lg border-[1.5px] border-line bg-white pl-3 focus-within:border-ink">
                <x-icon name="search" :size="18" class="shrink-0 text-muted" />
                <span class="sr-only">Search products</span>
                <input type="search" :value="q" @input="setParams({ q: $event.target.value })" placeholder="Search by product, brand or use"
                    class="h-12 w-full bg-transparent px-2 outline-none placeholder:text-muted">
            </label>
            <label class="flex items-center gap-2 text-sm font-semibold md:w-72">
                <span class="shrink-0">Sort by</span>
                <select x-model="sort" @change="setParams({ sort: $event.target.value })" class="field">
                    @foreach ($sorts as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        {{-- Categories --}}
        <div class="-mx-5 mt-4 flex gap-2 overflow-x-auto px-5 pb-1 md:mx-0 md:flex-wrap md:px-0">
            <button type="button" @click="pickCategory('')" :aria-pressed="!category" class="{{ $chip }}" :class="!category ? {{ $chipOn }} : {{ $chipOff }}">All products</button>
            @foreach ($categories as $category)
                <button type="button" @click="pickCategory(@js($category->slug))" :aria-pressed="category === @js($category->slug)"
                    class="{{ $chip }}" :class="category === @js($category->slug) ? {{ $chipOn }} : {{ $chipOff }}">{{ $category->label }}</button>
            @endforeach
        </div>

        <div class="mt-3 flex flex-col gap-3 md:flex-row md:flex-wrap md:items-center md:gap-x-5">
            <div class="-mx-5 flex items-center gap-2 overflow-x-auto px-5 pb-1 md:mx-0 md:flex-wrap md:px-0 md:pb-0">
                <span class="eyebrow text-muted">Brand</span>
                @foreach ($brands as $brand)
                    <button type="button" x-show="brandActive(@js($brand))" @click="setParams({ brand: brand === @js($brand) ? '' : @js($brand) })"
                        :aria-pressed="brand === @js($brand)" class="{{ $chip }}" :class="brand === @js($brand) ? {{ $chipOn }} : {{ $chipOff }}">{{ $brand }}</button>
                @endforeach
            </div>
            <template x-if="category === @js(config('site.menu_category'))">
                <div class="flex flex-col gap-3 md:flex-row md:gap-x-5">
                    <div class="flex items-center gap-2">
                        <span class="eyebrow text-muted">Type</span>
                        @foreach (['Bullet', 'Dome'] as $name)
                            <button type="button" @click="setParams({ type: type === '{{ $name }}' ? '' : '{{ $name }}' })" :aria-pressed="type === '{{ $name }}'"
                                class="{{ $chip }}" :class="type === '{{ $name }}' ? {{ $chipOn }} : {{ $chipOff }}">{{ $name }}</button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="eyebrow text-muted">Signal</span>
                        @foreach (['HD', 'IP'] as $name)
                            <button type="button" @click="setParams({ connection: connection === '{{ $name }}' ? '' : '{{ $name }}' })" :aria-pressed="connection === '{{ $name }}'"
                                class="{{ $chip }}" :class="connection === '{{ $name }}' ? {{ $chipOn }} : {{ $chipOff }}">{{ $name }}</button>
                        @endforeach
                    </div>
                </div>
            </template>
        </div>

        {{-- Price slider --}}
        <div class="mt-4" x-show="showSlider" x-cloak>
            <fieldset class="w-full rounded-xl border border-line bg-white px-4 pb-4 pt-3 md:max-w-md">
                <legend class="sr-only">Price</legend>
                <div class="flex items-baseline justify-between gap-3">
                    <span class="eyebrow text-muted" aria-hidden="true">Price</span>
                    <span class="font-mono text-sm font-semibold" aria-live="polite" x-text="priceSummary"></span>
                </div>
                <div aria-hidden="true" class="mt-3 flex h-10 items-end gap-[2px] px-[0.8rem]">
                    <template x-for="bar in bars" :key="bar.index">
                        <span class="flex-1 rounded-t-sm" :class="bar.inside ? 'bg-ink' : 'bg-line'" :style="{ height: bar.height }"></span>
                    </template>
                </div>
                <div class="range-dual" :style="{ '--from': (fromPosition / 10) + '%', '--to': (toPosition / 10) + '%' }">
                    <input type="range" min="0" max="1000" :value="fromPosition" @input="slideMin($event)"
                        aria-label="Lowest price" :aria-valuetext="formatPrice(from)" :style="{ zIndex: fromPosition > 990 ? 3 : 2 }">
                    <input type="range" min="0" max="1000" :value="toPosition" @input="slideMax($event)"
                        aria-label="Highest price" :aria-valuetext="formatPrice(to)">
                </div>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    @foreach (['min' => 'Min', 'max' => 'Max'] as $which => $label)
                        <label class="flex items-center rounded-lg border-[1.5px] border-line pl-3 focus-within:border-ink">
                            <span class="shrink-0 text-xs font-semibold text-muted">{{ $label }} ₹</span>
                            <input inputmode="numeric" :value="{{ $which === 'min' ? 'from' : 'to' }}.toLocaleString('en-IN')"
                                @blur="typePrice('{{ $which }}', $event.target.value)" @keydown.enter="typePrice('{{ $which }}', $event.target.value)"
                                aria-label="{{ $label }}imum price in rupees" class="h-10 w-full min-w-0 bg-transparent px-2 font-mono text-sm outline-none">
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div class="mb-4 mt-6 flex min-h-8 items-center justify-between">
            <p class="font-mono text-sm text-muted" aria-live="polite">
                <span x-text="results.length">{{ $products->count() }}</span> <span x-text="results.length === 1 ? 'product' : 'products'">products</span>
            </p>
            <button type="button" x-show="hasFilters" x-cloak @click="clearAll()" class="inline-flex items-center gap-1 text-sm font-semibold underline underline-offset-4">
                <x-icon name="close" :size="14" /> Clear filters
            </button>
        </div>

        <ul x-show="results.length > 0" class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($products as $index => $product)
                <li x-show="shown(@js($product->slug))" :style="{ order: rank(@js($product->slug)) }">
                    <x-product-card :product="$product" :eager="$index < 4" />
                </li>
            @endforeach
        </ul>
        <div x-show="results.length === 0" x-cloak class="rounded-xl border border-dashed border-line bg-white p-10 text-center">
            <p class="text-lg font-semibold">No products match these filters</p>
            <p class="mt-1 text-muted">Try a wider price range or fewer words, or message us. We may have it in the shop.</p>
        </div>
    </div>
@endsection
