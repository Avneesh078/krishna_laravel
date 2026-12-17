{{-- P9: the brands directory. Search and tabs filter in the browser. --}}
@extends('layouts.market', ['tab' => 'brands'])

@section('title', 'Brands')
@section('description', 'CCTV, mobile and computer accessory brands on '.config('marketplace.name').' and their products.')

@php
    $items = $brands->map(fn ($brand) => [
        'name' => mb_strtolower($brand->name), 'types' => $brand->types->pluck('key')->all(), 'official' => $brand->official,
    ]);
    $tabs = ['all' => 'All', 'cctv' => 'Security Accessories', 'mobile' => 'Mobile Accessories', 'computer' => 'Computer Accessories']
        + ($sample ? ['official' => 'Has official store'] : []);
@endphp

@section('content')
    <div class="lo-container lo-page sm-top"
        x-data="{
            items: @js($items),
            q: '',
            tab: 'all',
            shows(i) {
                const brand = this.items[i];
                return brand.name.includes(this.q.trim().toLowerCase())
                    && (this.tab === 'all' || (this.tab === 'official' ? brand.official : brand.types.includes(this.tab)));
            },
            get count() { return this.items.filter((brand, i) => this.shows(i)).length; },
        }">
        <div class="lo-row lo-between lo-pagehead">
            <div>
                <h1>Brands on {{ config('marketplace.name') }}</h1>
                <p class="lo-muted">{{ $brands->count() }} {{ Str::plural('brand', $brands->count()) }}. See their products and where to buy.</p>
            </div>
            <div class="lo-search">
                <x-icon name="search" :size="16" />
                <input type="search" x-model="q" placeholder="Search brand" aria-label="Search brand">
            </div>
        </div>

        <div class="lo-row lo-tabs lo-brandtabs">
            @foreach ($tabs as $key => $label)
                <button type="button" class="lo-tab {{ $key === 'all' ? 'on' : '' }}" :class="{ on: tab === '{{ $key }}' }" @click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>

        <div class="lo-grid lo-g4">
            @foreach ($brands as $i => $brand)
                <div class="lo-card lo-brandcard" x-show="shows({{ $i }})">
                    <div class="top">
                        <span class="lo-avatar purple">{{ Str::upper(Str::substr($brand->name, 0, 2)) }}</span>
                        <b>{{ $brand->name }}</b>
                    </div>
                    <div class="lo-row tags">
                        @foreach ($brand->types as $type)
                            <span class="lo-chip {{ $type['key'] }}">{{ $type['label'] }}</span>
                        @endforeach
                        @if ($brand->official)
                            <span class="lo-badge lo-b-green">Official store</span>
                        @endif
                    </div>
                    <dl class="lo-split">
                        <div><dt>Products</dt><dd>{{ $brand->products }}</dd></div>
                        <div><dt>{{ Str::plural('Seller', $brand->sellers) }}</dt><dd>{{ $brand->sellers }}</dd></div>
                        @if ($brand->rating)
                            <div><dt>Rating</dt><dd>{{ $brand->rating }}</dd></div>
                        @endif
                    </dl>
                    <a href="{{ route('brand', make_slug($brand->name)) }}" class="lo-btn lo-btn-outline lo-btn-sm lo-btn-block" aria-label="View {{ $brand->name }} brand page">View brand</a>
                </div>
            @endforeach
        </div>
        <p class="lo-empty" x-cloak x-show="count === 0">No brands match your search.</p>
    </div>
@endsection
