{{-- The LookOn logo. tone="light" for navy backgrounds. The mark is the same drawing as public/favicon.svg. --}}
@props(['tone' => 'ink'])
@php($light = $tone === 'light')
<a href="{{ $attributes->get('href', '/') }}" {{ $attributes->except('href')->class(['brandmark', 'light' => $light]) }} aria-label="{{ config('site.full_name') }} home">
    <svg viewBox="0 0 48 48" aria-hidden="true">
        <rect width="48" height="48" rx="13" fill="{{ $light ? '#fbc02d' : '#0b1f4b' }}" />
        <path d="M6.5 24C11 16.3 17 12.5 24 12.5S37 16.3 41.5 24C37 31.700 31 35.500 24 35.500S11 31.700 6.500 24Z" fill="{{ $light ? '#0b1f4b' : '#fbc02d' }}" />
        <circle cx="24" cy="24" r="8" fill="{{ $light ? '#fbc02d' : '#0b1f4b' }}" />
        <circle cx="24" cy="24" r="3.200" fill="{{ $light ? '#0b1f4b' : '#fbc02d' }}" />
        <circle cx="27" cy="21" r="1.800" fill="#fff" />
    </svg>
    <span class="bm-text">
        <span class="bm-name">Look<span>On</span></span>
        <span class="bm-by">by {{ config('site.name') }}</span>
    </span>
</a>
