{{-- P10: the stores that sell on the marketplace. Search and tabs filter in the browser. --}}
@extends('layouts.market', ['tab' => 'stores'])

@section('title', 'Stores near me')
@section('description', 'Stores selling CCTV, mobile and computer accessories in '.config('site.city').' on '.config('marketplace.name').'.')

@php
    $phone = config('site.phones')[1];
    $items = $stores->map(fn ($store) => [
        'text' => mb_strtolower($store->name.' '.$store->place), 'types' => $store->types->pluck('key')->all(), 'km' => $store->km,
    ]);
    $tabs = ['all' => 'All', 'cctv' => 'CCTV', 'mobile' => 'Mobile', 'computer' => 'Computer']
        + ($sample ? ['near' => 'Within 5 km'] : []);
@endphp

@section('content')
    <div class="lo-container lo-page sm-top"
        x-data="{
            items: @js($items),
            q: '',
            tab: 'all',
            shows(i) {
                const store = this.items[i];
                return store.text.includes(this.q.trim().toLowerCase())
                    && (this.tab === 'all' || (this.tab === 'near' ? store.km <= 5 : store.types.includes(this.tab)));
            },
            get count() { return this.items.filter((store, i) => this.shows(i)).length; },
        }">
        <div class="lo-row lo-between lo-pagehead">
            <div>
                <h1>Stores near me</h1>
                <p class="lo-muted">Showing stores around <b>{{ config('site.city') }} 486001</b>. Buy from a store you trust.</p>
            </div>
            <div class="lo-search">
                <x-icon name="search" :size="16" />
                <input type="search" x-model="q" placeholder="Search store or area" aria-label="Search store or area">
            </div>
        </div>

        <div class="lo-row lo-tabs lo-brandtabs">
            @foreach ($tabs as $key => $label)
                <button type="button" class="lo-tab {{ $key === 'all' ? 'on' : '' }}" :class="{ on: tab === '{{ $key }}' }" @click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>

        <div class="lo-stores">
            <div class="list">
                @foreach ($stores as $i => $store)
                    <div class="lo-card lo-storecard" x-show="shows({{ $i }})">
                        <span class="lo-avatar store">{{ $store->initials }}</span>
                        <div class="lo-grow">
                            <b>{{ $store->name }}</b>
                            @if ($store->verified)<span class="lo-badge lo-b-green">Verified dealer</span>@endif
                            <span class="lo-small lo-muted where">
                                <x-icon name="pin" :size="14" /> {{ $store->place }}
                                @if ($store->km !== null) · <b>{{ $store->km }} km</b> @endif
                                @if ($store->rating) · ★ {{ $store->rating }} @endif
                                · {{ $store->products }} {{ Str::plural('product', $store->products) }}
                            </span>
                            <div class="lo-row chips">
                                @foreach ($store->types as $type)
                                    <span class="lo-chip {{ $type['key'] }}">{{ $type['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                        <div class="lo-row actions">
                            @if ($store->slug)
                                @if ($store->own)
                                    <a href="tel:{{ $phone['tel'] }}" class="lo-btn lo-btn-outline lo-btn-sm">Call</a>
                                @endif
                                <a href="{{ route('store.page', $store->slug) }}" class="lo-btn lo-btn-sm">Visit store</a>
                            @else
                                <button type="button" class="lo-btn lo-btn-outline lo-btn-sm" disabled>Sample store</button>
                            @endif
                        </div>
                    </div>
                @endforeach
                <p class="lo-card lo-empty" x-cloak x-show="count === 0">No stores match your search.</p>
            </div>

            <div class="lo-map">
                <iframe title="Map showing {{ config('site.full_name') }}" src="{{ maps_embed_url() }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                <a href="{{ maps_url() }}" target="_blank" rel="noreferrer" class="lo-btn lo-btn-navy lo-btn-block">Get directions to {{ config('site.name') }}</a>
            </div>
        </div>
    </div>
@endsection
