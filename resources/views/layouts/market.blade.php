{{--
  Marketplace ("LookOn") pages: top bar, header, category tabs, the site footer and the shared cart drawer.
  Sections: title, description, content. Pass $tab for the current category tab, and
  $classic for pages written with Tailwind classes (shop, product, services, panels, …).
--}}
@extends('layouts.base', ['titleSuffix' => config('site.full_name')])

@php
    $site = config('site');
    $customer = auth('customer')->user();
    $storeData = ['products' => $catalog->cartJson(), 'whatsapp' => $site['whatsapp'], 'shop' => $site['full_name'], 'base' => url('/')];
    $tabs = [
        'home' => ['Home', '/'],
        'cctv' => ['Security Accessories', '/category/security'],
        'mobile' => ['Mobile Accessories', '/category/mobile'],
        'computer' => ['Computer Accessories', '/category/computer'],
        'brands' => ['Brands', '/brands'],
        'stores' => ['Stores near me', '/stores'],
    ];
    $tab ??= null;
    $phone = $site['phones'][1];
    $classic ??= false;
    $localBusiness = [
        '@context' => 'https://schema.org',
        '@type' => 'ElectronicsStore',
        'name' => $site['full_name'],
        'telephone' => array_column($site['phones'], 'tel'),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $site['address']['line1'].', '.$site['address']['line2'],
            'addressLocality' => $site['city'],
            'addressRegion' => 'Madhya Pradesh',
            'postalCode' => '486001',
            'addressCountry' => 'IN',
        ],
    ];
@endphp

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&display=swap" rel="stylesheet">
    @vite('resources/css/market.css')
@endpush

@section('body')
    <script type="application/json" id="store-data">@json($storeData)</script>
    <script type="application/ld+json">@json($localBusiness)</script>

    <div class="lo">
        <div class="lo-topbar">
            <div class="lo-container">
                <span>{{ config('marketplace.name') }} by {{ $site['name'] }} · {{ $site['city'] }} (M.P.) · <a href="tel:{{ $phone['tel'] }}">{{ str_replace(' ', '', $phone['label']) }}</a></span>
                <nav aria-label="Quick links">
                    <a href="{{ route('dealer') }}">Become a Dealer</a> &nbsp;·&nbsp;
                    <a href="{{ route('contact') }}">List your Brand</a> &nbsp;·&nbsp;
                    <a href="{{ route('track') }}">Track order</a>
                </nav>
            </div>
        </div>

        <header class="lo-header">
            <div class="lo-container">
                @include('market.logo')

                <form action="/shop" role="search" class="lo-search">
                    <x-icon name="search" :size="16" />
                    <input type="search" name="q" placeholder="Search CCTV cameras, chargers, keyboards, brands, stores…" aria-label="Search products">
                </form>

                <span class="lo-place"><x-icon name="pin" :size="16" /> {{ $site['city'] }} 486001</span>

                <div class="lo-actions">
                    <a href="{{ $customer ? route('account') : route('login') }}" class="lo-btn lo-btn-outline lo-btn-sm">{{ $customer ? 'My account' : 'Login / Sign up' }}</a>
                    <button type="button" x-data @click="$store.cart.open = true" class="lo-btn lo-btn-sm">
                        <x-icon name="cart" :size="16" /> Cart<span x-data x-cloak x-show="$store.cart.count > 0" x-text="`(${$store.cart.count})`"></span>
                    </button>
                </div>
            </div>
        </header>

        <nav class="lo-catnav" aria-label="Categories">
            <div class="lo-container">
                @foreach ($tabs as $key => [$label, $href])
                    <a href="{{ $href }}" @class(['on' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </nav>

        <main @class(['lo-classic' => $classic])>
            @yield('content')
        </main>
    </div>

    {{-- The same footer as the rest of the site. It sits outside .lo so the marketplace styles do not change it. --}}
    @include('partials.footer')

    @include('partials.cart-drawer')
@endsection
