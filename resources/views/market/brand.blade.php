{{-- P12: one brand, as a customer sees it: basic details, popular products and where to buy. --}}
@extends('layouts.market', ['tab' => 'brands'])

@php
    $initials = Str::upper(Str::substr($name, 0, 2));
    $shopUrl = '/shop?brand='.rawurlencode($name);
    $category = $types->map(fn ($type) => ['cctv' => 'Security Accessories', 'mobile' => 'Mobile Accessories', 'computer' => 'Computer Accessories'][$type['key']] ?? 'Other')->join(', ');
    $facts = array_filter([
        'Category' => $category,
        'Made in' => $details['made_in'] ?? null,
        'Warranty' => $details['warranty'] ?? null,
        'Since' => $details['since'] ?? null,
    ]);
    $rows = array_filter([
        'Brand' => $name,
        'Head office' => $details['office'] ?? null,
        'Customer care' => $details['care'] ?? null,
        'Support hours' => $details['hours'] ?? null,
        'Warranty' => $details['warranty'] ?? null,
        'Website' => $details['website'] ?? null,
    ]);
    $about = $details['about'] ?? "{$name} products sold on ".config('marketplace.name')." by local dealers. Compare prices and order online or on WhatsApp.";
    $stores = $sellers->whereNotNull('slug')->count();
@endphp

@section('title', $name)
@section('description', $name.' products, prices and where to buy on '.config('marketplace.name').'.')

@section('content')
    <section class="lo-brandhead">
        <div class="lo-container">
            <div class="logo" aria-hidden="true">{{ $initials }}</div>
            <div class="lo-grow">
                @if ($sample)<span class="lo-badge">VERIFIED BRAND</span>@endif
                <h1>{{ $name }}</h1>
                <div class="lo-small tag">
                    {{ $category }}{{ isset($details['joined']) ? ' · On '.config('marketplace.name').' since '.$details['joined'] : '' }}
                </div>
                <div class="lo-row lo-small facts">
                    @isset($details['office'])<span class="lo-inline"><x-icon name="pin" :size="14" /> {{ $details['office'] }}</span>@endisset
                    @isset($details['rating'])<span>★ {{ $details['rating'] }} ({{ number_format($details['ratings']) }} ratings)</span>@endisset
                    <span>{{ $total }} {{ Str::plural('product', $total) }}</span>
                    <span class="lo-inline"><x-icon name="store" :size="14" /> Sold by {{ $stores }} {{ Str::plural('store', $stores) }}</span>
                </div>
            </div>
            <div class="lo-row">
                <a href="{{ $shopUrl }}" class="lo-btn">Shop {{ $name }}</a>
                <button type="button" class="lo-btn lo-btn-ghost violet" :aria-pressed="on" x-text="on ? 'Following ✓' : 'Follow brand'" @click="toggle()"
                    x-data="{
                        key: 'follow-brand:' + @js(make_slug($name)),
                        on: false,
                        init() { try { this.on = localStorage.getItem(this.key) === '1' } catch {} },
                        toggle() { this.on = ! this.on; try { localStorage.setItem(this.key, this.on ? '1' : '0') } catch {} },
                    }">Follow brand</button>
            </div>
        </div>
    </section>

    <div class="lo-container lo-page sm-top">
        <nav class="lo-small lo-muted lo-crumbs" aria-label="Breadcrumb">
            <a href="/">Home</a> / <a href="{{ route('brands') }}">Brands</a> / {{ $name }}
        </nav>

        <div class="lo-brandpage">
            <div>
                <div class="lo-card">
                    <h2>About {{ $name }}</h2>
                    <p class="lo-muted">{{ $about }}</p>
                    <dl class="lo-facts">
                        @foreach ($facts as $label => $value)
                            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </div>

                <div class="lo-row lo-between lo-section">
                    <h2>Popular {{ $name }} products</h2>
                    <a href="{{ $shopUrl }}">View all {{ $total }}</a>
                </div>
                <div class="lo-pgrid lo-mt">
                    @foreach ($popular as $product)
                        @include('market.card', ['product' => $product, 'mode' => 'compare'])
                    @endforeach
                </div>

                @isset($details['reviews'])
                    <div class="lo-card lo-mt lo-reviews">
                        <div class="lo-row lo-between">
                            <h2>Customer reviews</h2>
                            <span class="lo-small"><b>{{ $details['rating'] }}</b> ★ · {{ number_format($details['ratings']) }} ratings</span>
                        </div>
                        @foreach ($details['reviews'] as $review)
                            <div class="item">
                                <b>{{ $review['name'] }}</b>
                                <span class="lo-star" aria-label="{{ $review['stars'] }} out of 5">{{ str_repeat('★', $review['stars']).str_repeat('☆', 5 - $review['stars']) }}</span>
                                <p class="lo-small lo-muted">{{ $review['text'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endisset
            </div>

            <aside>
                <div class="lo-card">
                    <h2>Brand details</h2>
                    <dl class="lo-kv">
                        @foreach ($rows as $label => $value)
                            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                        @endforeach
                    </dl>
                </div>

                <div class="lo-card lo-mt lo-where">
                    <h2>Where to buy</h2>
                    <span class="lo-small lo-muted">{{ $sample ? 'Official store and verified dealers near '.config('site.city').' 486001' : 'Stores that sell '.$name.' here' }}</span>
                    @foreach ($sellers as $seller)
                        <div class="item">
                            <span class="lo-avatar {{ $seller->tone === 'purple' ? 'purple' : 'amber' }}">{{ $seller->initials }}</span>
                            <div class="lo-grow">
                                <b>{{ $seller->name }}</b>
                                <span class="lo-badge lo-b-{{ $seller->tone }}">{{ $seller->badge }}</span>
                                <span class="lo-small lo-muted place"><x-icon name="pin" :size="12" /> {{ $seller->place }}</span>
                            </div>
                            @if ($seller->slug)
                                <a href="{{ route('store.page', $seller->slug) }}" class="lo-btn lo-btn-outline lo-btn-sm" aria-label="Visit {{ $seller->name }}">Visit</a>
                            @else
                                <button type="button" class="lo-btn lo-btn-outline lo-btn-sm" disabled title="Sample store">Visit</button>
                            @endif
                        </div>
                    @endforeach
                </div>

                @isset($details['service'])
                    <div class="lo-card lo-mt">
                        <h2>Service centres</h2>
                        <p class="lo-small lo-service">
                            @foreach ($details['service'] as $town => $centre)
                                <b>{{ $town }}:</b> {{ $centre }}<br>
                            @endforeach
                        </p>
                    </div>
                @endisset

                <div class="lo-note">Customers see basic brand details only. Business, pricing and credit information is shown only to verified dealers.</div>
            </aside>
        </div>
    </div>
@endsection
