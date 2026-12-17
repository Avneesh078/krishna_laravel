{{--
  Customer and dealer panels: a dark band with the page title and the panel tabs, then @section('panel').
  Needs $customer. Sections: title, eyebrow, heading, intro, panel.
  Approved dealers also get the dealer tabs.
--}}
@extends('layouts.market', ['classic' => true])

@push('head')
    <meta name="robots" content="noindex">
@endpush

@php
    $isDealer = $customer->isDealer();
    $tabs = array_filter([
        ['href' => route('account'), 'label' => 'My account', 'icon' => 'user', 'on' => request()->routeIs('account')],
        $isDealer ? ['href' => route('dealer.panel'), 'label' => 'Dealer overview', 'icon' => 'store', 'on' => request()->routeIs('dealer.panel')] : null,
        $isDealer ? ['href' => route('dealer.prices'), 'label' => 'Dealer prices & bulk order', 'icon' => 'tag', 'on' => request()->routeIs('dealer.prices')] : null,
        $isDealer ? ['href' => route('dealer.orders'), 'label' => 'Dealer orders', 'icon' => 'box', 'on' => request()->routeIs('dealer.orders')] : null,
    ]);
@endphp

@section('content')
    <section class="on-ink bg-ink text-white">
        <div class="wrap flex flex-col gap-4 pt-8 sm:flex-row sm:items-center sm:justify-between lg:pt-10">
            <div>
                <p class="eyebrow text-signal">@yield('eyebrow', 'My account')</p>
                <h1 class="display mt-2 text-3xl sm:text-4xl">@yield('heading')</h1>
                <p class="mt-1 text-white/70">@yield('intro')</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn border border-white/25 bg-white/10 text-white hover:bg-white/20"><x-icon name="logout" :size="18" /> Logout</button>
            </form>
        </div>
        @if (count($tabs) > 1)
            <nav aria-label="Account" class="wrap mt-6 flex gap-1 overflow-x-auto">
                @foreach ($tabs as $tab)
                    <a href="{{ $tab['href'] }}" @if ($tab['on']) aria-current="page" @endif
                        class="inline-flex shrink-0 items-center gap-2 rounded-t-xl px-4 py-3 text-sm font-semibold transition-colors {{ $tab['on'] ? 'bg-paper text-ink' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        <x-icon :name="$tab['icon']" :size="17" /> {{ $tab['label'] }}
                    </a>
                @endforeach
            </nav>
        @else
            <div class="h-8"></div>
        @endif
    </section>

    <div class="bg-paper">
        <div class="wrap py-8 lg:py-10">
            @if (session('status'))
                <p role="status" class="mb-5 rounded-lg bg-wa/10 px-4 py-2.5 font-semibold text-wa">{{ session('status') }}</p>
            @endif
            @yield('panel')
        </div>
    </div>
@endsection
