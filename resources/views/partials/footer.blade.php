@php
    $site = config('site');
    $quickLinks = [
        '/' => 'Home', '/shop' => 'Shop', '/kit-builder' => 'CCTV Kit Builder', '/services' => 'Services',
        '/contact' => 'Contact & visit the shop', '/track' => 'Track your order', '/dealer-registration' => 'Dealer registration',
    ];
    $serviceLinks = ['CCTV installation', 'CCTV repair & AMC', 'PoE and networking', 'Computer sales & support', 'Mobile accessories advice'];
@endphp

{{-- Help band --}}
<section aria-label="Need help" class="mt-auto bg-signal text-ink">
    <div class="wrap flex flex-col gap-5 py-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-4">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-white shadow-sm">
                <x-icon name="headset" :size="26" />
            </span>
            <div>
                <p class="display text-xl sm:text-2xl">Need help? Contact us today!</p>
                <p class="mt-1 text-sm text-ink/75">CCTV, mobile or computer accessories, we are ready to help.</p>
            </div>
        </div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-8">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-xl font-bold sm:text-2xl">
                <x-icon name="phone" :size="24" />
                @foreach ($site['phones'] as $phone)
                    <a href="tel:{{ $phone['tel'] }}" class="hover:underline">{{ $phone['label'] }}</a>@if (! $loop->last)<span class="text-ink/40">|</span>@endif
                @endforeach
            </p>
            <a href="{{ wa('help') }}" target="_blank" rel="noreferrer" class="btn btn-wa rounded-full shadow-md shadow-ink/15">
                <x-icon name="whatsapp" /> Chat on WhatsApp <x-icon name="arrow" :size="18" />
            </a>
        </div>
    </div>
</section>

<footer class="on-ink grid-texture bg-ink text-white/80">
    <div class="wrap grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1.3fr]">
        <div>
            <x-logo tone="light" />
            <p class="mt-4 max-w-xs text-sm leading-relaxed">
                {{ $site['full_name'] }}: {{ implode(', ', $site['lines']) }} for homes, shops and offices in {{ $site['city'] }}, with installation and after-sales support.
            </p>
            <p class="mt-5 text-lg font-extrabold italic text-signal">{{ $site['tagline'] }}</p>
        </div>

        <div>
            <h2 class="font-bold text-white">Quick links</h2>
            <ul class="mt-3 space-y-0.5 text-sm">
                @foreach ($quickLinks as $href => $label)
                    <li><a href="{{ $href }}" class="inline-flex items-center gap-1.5 py-1.5 hover:text-signal"><x-icon name="chevron" :size="14" class="text-signal" /> {{ $label }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="font-bold text-white">Our categories</h2>
            <ul class="mt-3 space-y-0.5 text-sm">
                @foreach ($catalog->specialities() as $speciality)
                    <li><a href="{{ $speciality->href }}" class="inline-flex items-center gap-1.5 py-1.5 hover:text-signal"><x-icon name="chevron" :size="14" class="text-signal" /> {{ $speciality->title }}</a></li>
                @endforeach
                @foreach ($catalog->storeCategories()->whereIn('slug', ['power', 'network']) as $category)
                    <li><a href="/shop?category={{ $category->slug }}" class="inline-flex items-center gap-1.5 py-1.5 hover:text-signal"><x-icon name="chevron" :size="14" class="text-signal" /> {{ $category->label }}</a></li>
                @endforeach
                <li><a href="/kit-builder" class="inline-flex items-center gap-1.5 py-1.5 hover:text-signal"><x-icon name="chevron" :size="14" class="text-signal" /> CCTV kits &amp; packages</a></li>
            </ul>
        </div>

        <div>
            <h2 class="font-bold text-white">Our services</h2>
            <ul class="mt-3 space-y-0.5 text-sm">
                @foreach ($serviceLinks as $label)
                    <li><a href="/services" class="inline-flex items-center gap-1.5 py-1.5 hover:text-signal"><x-icon name="chevron" :size="14" class="text-signal" /> {{ $label }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="font-bold text-white">Get in touch</h2>
            <address class="mt-4 space-y-3 text-sm not-italic">
                <a href="{{ maps_url() }}" target="_blank" rel="noreferrer" class="flex gap-2 hover:text-signal">
                    <x-icon name="pin" :size="18" class="mt-0.5 shrink-0 text-signal" />
                    <span>{{ $site['address']['line1'] }}, {{ $site['address']['line2'] }}, {{ $site['address']['line3'] }}</span>
                </a>
                <p class="flex items-center gap-2">
                    <x-icon name="phone" :size="18" class="shrink-0 text-signal" />
                    <span>
                        @foreach ($site['phones'] as $phone)
                            <a href="tel:{{ $phone['tel'] }}" class="hover:text-signal">{{ $phone['label'] }}</a>@if (! $loop->last) | @endif
                        @endforeach
                    </span>
                </p>
                @if ($site['email'] ?? null)
                    <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-2 break-all hover:text-signal">
                        <x-icon name="mail" :size="18" class="shrink-0 text-signal" /> {{ $site['email'] }}
                    </a>
                @endif
                <a href="{{ wa('general') }}" target="_blank" rel="noreferrer" class="flex items-center gap-2 hover:text-signal">
                    <x-icon name="whatsapp" :size="18" class="shrink-0 text-signal" /> WhatsApp us
                </a>
            </address>
            @if (array_filter($site['social'] ?? []))
                <h2 class="mt-6 font-bold text-white">Follow us</h2>
                <div class="mt-3">@include('partials.social', ['size' => 'md'])</div>
            @endif
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="wrap flex flex-col gap-2 py-5 text-sm text-white/55 sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ now()->year }} {{ $site['full_name'] }}. All rights reserved.</p>
            <p class="font-semibold italic text-signal">{{ $site['tagline'] }}</p>
        </div>
    </div>
</footer>
