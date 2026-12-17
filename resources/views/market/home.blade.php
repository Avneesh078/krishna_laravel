{{-- P1: marketplace home. --}}
@extends('layouts.market', ['tab' => 'home'])

@section('title', 'Brands, dealers and customers on one platform')

@section('content')
    @php
        $categoryInfo = [
            'cctv' => ['Security Accessories', 'Cameras, DVR/NVR, power, cables'],
            'mobile' => ['Mobile Accessories', 'Chargers, earbuds, power banks'],
            'computer' => ['Computer Accessories', 'Mice, pen drives, toner'],
        ];
        $steps = [
            ['Brand lists products', 'Sets base price, MOQ and credit terms for dealers'],
            ['Dealer buys in bulk', 'On credit or advance. Brand delivers the bulk order.'],
            ['Dealer sets own price', 'Brand price ₹500 → dealer sells at ₹650 in their store'],
            ['Customer buys one item', 'Pays the seller directly. Seller delivers. Everything tracked.'],
        ];
    @endphp

    <section class="lo-hero">
        <div class="lo-container">
            <div>
                <span class="lo-badge lo-b-yellow">BRANDS · DEALERS · CUSTOMERS</span>
                <h1>One platform for brands, dealers and customers</h1>
                <p>Buy CCTV, mobile and computer accessories from local dealers at their best price. Dealers source in bulk directly from brands, on credit or advance.</p>
                <div class="lo-row cta">
                    <a href="/shop" class="lo-btn">Shop products</a>
                    <a href="{{ route('dealer') }}" class="lo-btn lo-btn-ghost">Open a dealer store</a>
                </div>
                <dl class="lo-row stats">
                    @foreach (['brands' => 'brands', 'stores' => 'dealer stores', 'products' => 'products'] as $key => $label)
                        <div><dt>{{ $stats[$key] }}</dt><dd>{{ $label }}</dd></div>
                    @endforeach
                </dl>
            </div>
            <img src="/market/hero.jpg" alt="CCTV cameras, a laptop, phones and earbuds" width="660" height="309">
        </div>
    </section>

    <div class="lo-container lo-page">
        <div class="lo-grid lo-g3">
            <div class="lo-aud customers">
                <x-icon name="user" :size="28" />
                <h2>Customers</h2>
                <p>Buy single products from trusted local dealers or brands. Compare prices, track orders and see your payment history.</p>
                <a href="/shop" class="lo-btn">Start shopping</a>
            </div>
            <div class="lo-aud dealers">
                <x-icon name="store" :size="28" />
                <h2>Dealers &amp; Retailers</h2>
                <p>Open your own {{ config('marketplace.name') }} store. Buy bulk from brands on credit or advance, set your own selling price, sell to customers.</p>
                <a href="{{ route('dealer') }}" class="lo-btn">Become a dealer</a>
            </div>
            <div class="lo-aud brands">
                <x-icon name="tag" :size="28" />
                <h2>Brands</h2>
                <p>List your products, give bulk deals to dealers with your own terms, track credit, and optionally sell direct.</p>
                <a href="{{ route('contact') }}" class="lo-btn">List your brand</a>
            </div>
        </div>

        <h2 class="lo-section">Shop by category</h2>
        <div class="lo-grid lo-g3">
            @foreach ($categoryInfo as $key => [$title, $text])
                @php($speciality = $specialities->firstWhere('key', $key))
                <a href="{{ $speciality->href ?? '/shop' }}" class="lo-catcard {{ $key }}">
                    <div class="lo-row lo-between">
                        <x-icon :name="['cctv' => 'camera', 'mobile' => 'smartphone', 'computer' => 'monitor'][$key]" :size="28" />
                        <span class="lo-badge">{{ $speciality?->products->count() ?? 0 }} products</span>
                    </div>
                    <h2>{{ $title }}</h2>
                    <p>{{ $text }}</p>
                </a>
            @endforeach
        </div>

        @if ($deals->isNotEmpty())
            <div class="lo-row lo-between lo-section">
                <h2>Best prices from dealers near you</h2>
                <a href="/shop">View all</a>
            </div>
            <div class="lo-pgrid">
                @foreach ($deals as $product)
                    @include('market.card', ['product' => $product])
                @endforeach
            </div>
        @endif

        <h2 class="lo-section">How {{ config('marketplace.name') }} works</h2>
        <ol class="lo-flow">
            @foreach ($steps as [$title, $text])
                <li class="st">
                    <span class="lo-badge lo-b-navy">{{ $loop->iteration }}</span>
                    <h3>{{ $title }}</h3>
                    <p class="lo-small lo-muted">{{ $text }}</p>
                </li>
                @unless ($loop->last)<li class="ar" aria-hidden="true">→</li>@endunless
            @endforeach
        </ol>

        @if ($brands->isNotEmpty())
            <h2 class="lo-section" id="brands">Top brands on {{ config('marketplace.name') }}</h2>
            <div class="lo-grid lo-g6">
                @foreach ($brands as $brand => $label)
                    <a href="{{ route('brand', make_slug($brand)) }}" class="lo-card lo-brand">
                        <b>{{ $brand }}</b>
                        <span class="lo-small lo-muted">{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
