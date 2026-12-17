@extends('layouts.admin')

@section('title', 'Products')
@section('heading', 'Products')
@section('actions')
    <a href="/admin/products/new" class="btn btn-signal">+ Add product</a>
@endsection

@php
    $labels = $categories->pluck('label', 'slug');
    $viewHref = function ($id) use ($q, $category) {
        $query = http_build_query(array_filter(['q' => $q, 'category' => $category, 'show' => $id]));

        return $query ? "/admin/products?{$query}" : '/admin/products';
    };
@endphp

@section('content')
    @if (session('error'))
        <p role="alert" class="mb-5 rounded-lg bg-rec/10 px-4 py-3 font-semibold text-rec">{{ session('error') }}</p>
    @endif

    <form action="/admin/products" role="search" class="flex flex-col gap-2 sm:flex-row">
        @if ($show)
            <input type="hidden" name="show" value="{{ $show }}">
        @endif
        <label for="product-search" class="sr-only">Search products</label>
        <input id="product-search" name="q" type="search" value="{{ $q }}" placeholder="Search name, brand or web address" class="field sm:max-w-sm">
        <label for="product-category" class="sr-only">Category</label>
        <select id="product-category" name="category" class="field sm:max-w-56">
            <option value="">All categories</option>
            @foreach ($categories as $item)
                <option value="{{ $item->slug }}" @selected($category === $item->slug)>{{ $item->label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-ink shrink-0">Filter</button>
    </form>

    <nav aria-label="Show" class="mt-4 flex gap-2 overflow-x-auto pb-1">
        @foreach ($views as $id => $label)
            <a href="{{ $viewHref($id) }}" @if ($show === $id) aria-current="page" @endif
                class="min-h-10 shrink-0 rounded-lg border-[1.5px] px-3.5 py-2 text-sm font-semibold {{ $show === $id ? 'border-ink bg-ink text-white' : 'border-line bg-white' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <p class="mb-3 mt-5 font-mono text-sm text-muted">{{ $products->count() }} of {{ $total }} products</p>

    @if ($products->isEmpty())
        <p class="rounded-xl border border-dashed border-line bg-white p-10 text-center text-muted">No products match these filters.</p>
    @else
        <ul class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-white">
            @foreach ($products as $product)
                @php($toggles = [
                    ['field' => 'listed', 'on' => $product->listed, 'onLabel' => 'In store', 'offLabel' => 'Hidden', 'onStyle' => 'bg-ink text-white'],
                    ['field' => 'in_stock', 'on' => $product->in_stock, 'onLabel' => 'In stock', 'offLabel' => 'Out of stock', 'onStyle' => 'bg-wa text-white'],
                    ['field' => 'featured', 'on' => $product->featured, 'onLabel' => '★ Popular', 'offLabel' => '☆ Popular', 'onStyle' => 'bg-signal text-ink'],
                ])
                <li>
                    <div class="grid grid-cols-[3.5rem_1fr] gap-x-3 gap-y-3 p-3 sm:p-4 lg:grid-cols-[3.5rem_minmax(0,1fr)_auto_auto] lg:items-center {{ $product->listed ? '' : 'bg-paper/70' }}">
                        <a href="{{ route('admin.products.edit', $product) }}" class="relative block h-14 w-14 overflow-hidden rounded-lg border border-line bg-white">
                            <img src="{{ $product->image() }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-contain">
                        </a>

                        <div class="min-w-0">
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold leading-snug hover:underline">{{ $product->name }}</a>
                            <p class="mt-0.5 truncate text-sm text-muted">{{ $product->brand }} · {{ $labels[$product->category] ?? $product->category }}</p>
                        </div>

                        <form method="POST" action="{{ route('admin.products.quick', $product) }}" class="col-span-2 flex items-center gap-2 lg:col-span-1">
                            @csrf
                            <input type="hidden" name="field" value="price">
                            <label for="price-{{ $product->id }}" class="text-sm font-semibold text-muted">₹</label>
                            <input id="price-{{ $product->id }}" name="value" inputmode="numeric" required pattern="(?=.*[1-9])[0-9,]{1,10}"
                                title="Whole rupees from 1 to 1,00,00,000" value="{{ $product->price }}" aria-label="Price of {{ $product->name }}"
                                class="field !min-h-9 !w-28 !py-1 font-mono">
                            <button type="submit" class="btn btn-ghost !min-h-9 !px-3 !py-1 text-sm">Save</button>
                            @if ($product->mrp && $product->mrp > $product->price)
                                <s class="font-mono text-xs text-muted" title="MRP">{{ format_price($product->mrp) }}</s>
                            @endif
                        </form>

                        <div class="col-span-2 flex flex-wrap items-center gap-2 lg:col-span-1 lg:justify-end">
                            @foreach ($toggles as $toggle)
                                <form method="POST" action="{{ route('admin.products.quick', $product) }}">
                                    @csrf
                                    <input type="hidden" name="field" value="{{ $toggle['field'] }}">
                                    <input type="hidden" name="value" value="{{ $toggle['on'] ? '0' : '1' }}">
                                    <button type="submit" title='Click to switch to "{{ $toggle['on'] ? $toggle['offLabel'] : $toggle['onLabel'] }}"'
                                        aria-label="{{ $product->name }}: {{ $toggle['on'] ? $toggle['onLabel'] : $toggle['offLabel'] }}. Switch to {{ $toggle['on'] ? $toggle['offLabel'] : $toggle['onLabel'] }}"
                                        class="min-h-9 rounded-md px-2.5 text-xs font-bold whitespace-nowrap transition-opacity hover:opacity-80 {{ $toggle['on'] ? $toggle['onStyle'] : 'bg-line text-muted' }}">
                                        {{ $toggle['on'] ? $toggle['onLabel'] : $toggle['offLabel'] }}
                                    </button>
                                </form>
                            @endforeach
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-ink !min-h-9 !px-3 !py-1 text-sm">Edit</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
