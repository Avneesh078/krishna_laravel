@extends('layouts.market', ['classic' => true])

@section('title', 'Our Services: CCTV, Mobile & Computer')
@section('description', 'CCTV installation, repair and AMC, mobile accessory fitting and advice, and computer setup, upgrades and repair in Rewa from LookOn by Krishna Enterprises.')

@php
    $city = config('site.city');
    $heroPoints = ['Certified Technicians', 'Free CCTV Site Visit', 'Same-day Support', 'AMC Plans'];

    // Full class names, so Tailwind finds them in this file.
    $categories = [
        [
            'key' => 'cctv', 'title' => 'Security Accessories', 'icon' => 'camera',
            'head' => 'from-ink to-ink-3', 'tile' => 'bg-[#e9eef8] text-ink-3', 'btn' => 'bg-ink text-white hover:bg-ink-3',
            'photo' => '/catalog/dome-installation.jpg', 'product' => null,
            'items' => [
                ['icon' => 'camera', 'title' => 'CCTV Installation', 'text' => 'Site survey, camera planning, cabling, DVR/NVR and mobile view setup.'],
                ['icon' => 'wrench', 'title' => 'CCTV Repair & Upgrade', 'text' => 'Camera and DVR repair, HDD replacement and HD upgrades.'],
                ['icon' => 'box', 'title' => 'CCTV Kits & Packages', 'text' => 'Ready packages for homes, shops and offices, built to your budget.'],
                ['icon' => 'shield', 'title' => 'CCTV AMC', 'text' => 'Preventive visits, priority repairs and health checks.'],
            ],
            'button' => 'Book Free Site Visit', 'href' => '#book',
        ],
        [
            'key' => 'mobile', 'title' => 'Mobile Accessories', 'icon' => 'smartphone',
            'head' => 'from-[#b45309] to-[#f59e0b]', 'tile' => 'bg-[#fff1dc] text-[#c2610a]', 'btn' => 'bg-[#ea7a0c] text-white hover:bg-[#c2610a]',
            'photo' => null, 'product' => 'xiaomi-33w-combo',
            'items' => [
                ['icon' => 'smartphone', 'title' => 'Screen-Guard Fitting', 'text' => 'Bubble-free tempered glass fitting for many mobile models.'],
                ['icon' => 'check', 'title' => 'Right Accessory Advice', 'text' => 'Compatible fast chargers, cables and earbuds for your phone.'],
                ['icon' => 'shield', 'title' => 'Easy Replacement', 'text' => 'Quick replacement on eligible accessories under warranty.'],
                ['icon' => 'tag', 'title' => 'Bulk & Retailer Supply', 'text' => 'Accessory packs and dealer pricing for mobile shops.'],
            ],
            'button' => 'Visit Our Store', 'href' => '/contact',
        ],
        [
            'key' => 'computer', 'title' => 'Computer Accessories', 'icon' => 'monitor',
            'head' => 'from-[#1e3a8a] to-[#2563eb]', 'tile' => 'bg-[#e8eeff] text-[#1d4ed8]', 'btn' => 'bg-[#1d4ed8] text-white hover:bg-[#1e40af]',
            'photo' => null, 'product' => 'hp-m10',
            'items' => [
                ['icon' => 'monitor', 'title' => 'Laptop & PC Setup', 'text' => 'New laptop or desktop setup, operating system and everyday software.'],
                ['icon' => 'box', 'title' => 'SSD & RAM Upgrades', 'text' => 'Make an old laptop faster with SSD, RAM and battery upgrades.'],
                ['icon' => 'wrench', 'title' => 'Repair Service', 'text' => 'Diagnosis and repair of laptops, desktops and accessories.'],
                ['icon' => 'calendar', 'title' => 'Computer AMC', 'text' => 'Office AMC with scheduled maintenance and priority support.'],
            ],
            'button' => 'Book Computer Service', 'href' => '#book',
        ],
    ];

    $steps = [
        ['title' => 'Tell Us Your Need', 'text' => 'Call, WhatsApp or fill the form for CCTV, mobile or computer needs.'],
        ['title' => 'Expert Advice & Quote', 'text' => 'Get the right product suggestion and a transparent quote.'],
        ['title' => 'Delivery & Installation', 'text' => 'We deliver, fit and set up everything for you.'],
        ['title' => 'After-Sales Support', 'text' => 'Warranty, replacement and AMC whenever you need it.'],
    ];

    $plans = config('site.amc_plans', []);

    // The booking form: each category's services, in the order shown in the dropdown.
    $booking = [
        'cctv' => ['label' => 'CCTV', 'icon' => 'camera', 'dot' => 'bg-ink text-white', 'services' => ['CCTV Installation', 'Free Site Visit', 'CCTV Repair & Upgrade', 'CCTV AMC', 'CCTV Kit / Package']],
        'mobile' => ['label' => 'Mobile', 'icon' => 'smartphone', 'dot' => 'bg-[#ea7a0c] text-white', 'services' => ['Screen-Guard Fitting', 'Accessory Advice', 'Accessory Replacement', 'Bulk / Retailer Supply']],
        'computer' => ['label' => 'Computer', 'icon' => 'monitor', 'dot' => 'bg-[#1d4ed8] text-white', 'services' => ['Laptop / PC Setup', 'SSD / RAM Upgrade', 'Laptop / PC Repair', 'Computer AMC', 'Printer & Toner']],
    ];
    $bookingOptions = collect($booking)->map(fn ($option) => ['label' => $option['label'], 'services' => $option['services']])->all();
    $bookPoints = ["Free CCTV site visit in {$city} city", 'In-store accessory fitting & advice', 'Computer pickup & on-site service'];
    $today = now()->toDateString();
@endphp

@section('content')
    {{-- Hero --}}
    <section class="on-ink relative overflow-hidden bg-ink text-white">
        <img src="/catalog/dome-installation.jpg" alt="Our technician installing a CCTV dome camera" fetchpriority="high"
            class="absolute inset-y-0 right-0 hidden h-full w-[55%] object-cover object-[center_75%] md:block">
        <div aria-hidden="true" class="absolute inset-0 hidden bg-gradient-to-r from-ink from-45% via-ink/80 to-ink/0 md:block"></div>
        <div class="wrap relative py-14 lg:py-20">
            <h1 class="display text-4xl sm:text-5xl lg:text-6xl">Our Services</h1>
            <p class="mt-3 max-w-xl text-lg font-semibold text-white/85 sm:text-xl">Expert Support for CCTV, Mobile &amp; Computer Accessories</p>
            <ul class="mt-6 flex max-w-2xl flex-wrap gap-x-6 gap-y-3 text-sm font-semibold">
                @foreach ($heroPoints as $point)
                    <li class="flex items-center gap-2">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-signal text-ink"><x-icon name="check" :size="13" /></span> {{ $point }}
                    </li>
                @endforeach
            </ul>
            <a href="#book" class="btn btn-signal mt-8 !min-h-12">Book a Service <x-icon name="arrow" :size="18" /></a>
        </div>
    </section>

    {{-- Services by category --}}
    <section class="wrap py-14 lg:py-20">
        <h2 class="display text-3xl sm:text-4xl">Services by Category</h2>
        <p class="mt-2 text-muted">Pick your category to see how we help you before and after you buy.</p>
        <ul class="mt-8 grid gap-5 lg:grid-cols-3">
            @foreach ($categories as $category)
                <li class="flex flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
                    <div class="on-ink relative min-h-40 overflow-hidden bg-gradient-to-br p-6 text-white {{ $category['head'] }}">
                        @if ($category['photo'])
                            <img src="{{ $category['photo'] }}" alt="" loading="lazy" class="absolute bottom-0 right-0 h-[170%] w-3/5 object-cover object-bottom opacity-50">
                            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-ink via-ink/70 to-transparent"></div>
                        @else
                            <span aria-hidden="true" class="absolute -bottom-4 -right-3 grid h-28 w-28 rotate-[-6deg] place-items-center overflow-hidden rounded-2xl bg-white p-2 shadow-2xl shadow-black/30">
                                <img src="{{ image_path($category['product']) }}" alt="" loading="lazy" class="h-full w-full object-contain">
                            </span>
                        @endif
                        <span class="relative grid h-10 w-10 place-items-center rounded-lg bg-white/15"><x-icon :name="$category['icon']" :size="20" /></span>
                        <h3 class="display relative mt-4 max-w-[62%] text-2xl leading-tight">{{ $category['title'] }}</h3>
                        <p class="relative mt-1 text-sm text-white/75">Services</p>
                    </div>
                    <ul class="flex-1 divide-y divide-line px-5">
                        @foreach ($category['items'] as $item)
                            <li class="flex gap-3 py-4">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg {{ $category['tile'] }}"><x-icon :name="$item['icon']" :size="19" /></span>
                                <span>
                                    <span class="block font-bold">{{ $item['title'] }}</span>
                                    <span class="mt-0.5 block text-sm leading-relaxed text-muted">{{ $item['text'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="p-5 pt-1">
                        @if ($category['href'] === '#book')
                            <a href="#book" x-data @click="$dispatch('book-service', @js($category['key']))"
                                class="flex h-12 items-center justify-center gap-2 rounded-lg text-sm font-bold transition-colors {{ $category['btn'] }}">{{ $category['button'] }} <x-icon name="arrow" :size="17" /></a>
                        @else
                            <a href="{{ $category['href'] }}" class="flex h-12 items-center justify-center gap-2 rounded-lg text-sm font-bold transition-colors {{ $category['btn'] }}">{{ $category['button'] }} <x-icon name="arrow" :size="17" /></a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- How it works --}}
    <section class="on-ink bg-ink text-white">
        <div class="wrap py-14 lg:py-16">
            <h2 class="display text-3xl sm:text-4xl">How It Works</h2>
            <p class="mt-2 text-white/70">Simple 4-step process from enquiry to support.</p>
            <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($steps as $index => $step)
                    <li class="rounded-2xl border border-white/10 bg-white/[0.07] p-6">
                        <span class="grid h-10 w-10 place-items-center rounded-full bg-signal font-bold text-ink">{{ $index + 1 }}</span>
                        <h3 class="mt-4 text-lg font-bold">{{ $step['title'] }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-white/70">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- AMC plans --}}
    @if (count($plans) > 0)
        <section id="plans" class="wrap scroll-mt-24 py-14 lg:py-20">
            <h2 class="display text-3xl sm:text-4xl">AMC &amp; Maintenance Plans</h2>
            <p class="mt-2 text-muted">Keep your CCTV and computers running smoothly all year (indicative pricing).</p>
            <ul class="mt-10 grid items-stretch gap-5 md:grid-cols-3">
                @foreach ($plans as $plan)
                    <li class="relative flex flex-col rounded-2xl p-7 {{ $plan['popular'] ? 'on-ink bg-ink text-white shadow-xl shadow-ink/25 md:-my-3' : 'border border-line bg-white shadow-sm' }}">
                        @if ($plan['popular'])
                            <span class="absolute -top-3 left-6 rounded-full bg-signal px-3 py-1 text-xs font-bold text-ink">Most Popular</span>
                        @endif
                        <h3 class="text-lg font-bold">{{ $plan['name'] }}</h3>
                        <p class="text-sm {{ $plan['popular'] ? 'text-white/65' : 'text-muted' }}">{{ $plan['for'] }}</p>
                        <p class="mt-5"><span class="display text-4xl">{{ format_price($plan['price']) }}</span> <span class="text-sm {{ $plan['popular'] ? 'text-white/65' : 'text-muted' }}">/year</span></p>
                        <ul class="mt-6 flex-1 space-y-3 text-sm">
                            @foreach ($plan['points'] as $point)
                                <li class="flex items-center gap-2.5">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full {{ $plan['popular'] ? 'bg-signal text-ink' : 'bg-ink text-white' }}"><x-icon name="check" :size="12" /></span> {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ wa('amc_plan', ['sections' => ['📋 Plan' => ['Plan' => $plan['name'], 'Price' => format_price($plan['price']).' / year']], 'link' => route('services').'#plans']) }}" target="_blank" rel="noreferrer"
                            class="mt-7 flex h-12 items-center justify-center gap-2 rounded-lg text-sm font-bold transition-colors {{ $plan['popular'] ? 'bg-signal text-ink hover:bg-signal-deep' : 'bg-ink text-white hover:bg-ink-3' }}">
                            Choose Plan <x-icon name="arrow" :size="17" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Book a service --}}
    <section id="book" class="wrap scroll-mt-24 {{ count($plans) > 0 ? '' : 'pt-14 lg:pt-20' }}">
        <div class="on-ink grid gap-8 rounded-2xl bg-gradient-to-br from-ink-2 to-[#1d4ed8] p-6 text-white sm:p-9 lg:grid-cols-[2fr_3fr] lg:items-center lg:gap-12">
            <div>
                <h2 class="display text-3xl sm:text-4xl">Book a Service or Site Visit</h2>
                <p class="mt-3 text-white/80">Choose a category and send your request. Our expert will contact you to confirm the visit.</p>
                <ul class="mt-6 space-y-3 text-sm font-semibold">
                    @foreach ($bookPoints as $point)
                        <li class="flex items-center gap-2.5">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-signal text-ink"><x-icon name="check" :size="13" /></span> {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <form x-data="serviceBooking(@js($bookingOptions), 'cctv')" @submit.prevent="send()" novalidate class="rounded-2xl bg-white p-5 text-ink shadow-xl sm:p-7">
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold">Service Category <span class="text-rec">*</span></legend>
                    <div class="grid grid-cols-3 gap-2 sm:gap-3">
                        @foreach ($booking as $key => $option)
                            {{-- The chosen card's colours come from Alpine alone, never from the static class. --}}
                            <label :class="category === @js($key) ? 'border-ink bg-[#eef2fa] ring-1 ring-ink' : 'border-line hover:border-ink/40'"
                                class="flex cursor-pointer items-center gap-2 rounded-xl border p-2.5 text-sm font-semibold transition-colors sm:p-3">
                                <input type="radio" name="category" value="{{ $key }}" :checked="category === @js($key)" @change="pick(@js($key))" class="sr-only" @checked($key === 'cctv')>
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $option['dot'] }}"><x-icon :name="$option['icon']" :size="15" /></span>
                                {{ $option['label'] }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Full Name <span class="text-rec">*</span></span>
                        <input id="book-name" required autocomplete="name" x-model="name" placeholder="Enter your name" class="field">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Mobile Number <span class="text-rec">*</span></span>
                        <input id="book-phone" type="tel" required autocomplete="tel" inputmode="tel" x-model="phone" placeholder="+91 98765 43210" class="field"
                            :aria-invalid="(tried && !phoneOk).toString()" aria-describedby="book-phone-error">
                        <span id="book-phone-error" x-show="tried && !phoneOk" x-cloak class="mt-1 block text-xs font-semibold text-rec">Please enter a 10-digit mobile number.</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Service Required</span>
                        <select id="book-service" x-model="service" class="field">
                            <template x-for="item in options[category].services" :key="category + item">
                                <option :value="item" x-text="item" :selected="item === service"></option>
                            </template>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Preferred Date</span>
                        <input id="book-date" type="date" min="{{ $today }}" x-model="date" class="field">
                    </label>
                </div>

                <button type="submit" :disabled="!name.trim()" class="btn btn-signal mt-6 w-full disabled:cursor-not-allowed disabled:opacity-60">
                    Request Service <x-icon name="arrow" :size="18" />
                </button>
                <p class="mt-2 text-center text-xs text-muted">Your request opens in WhatsApp, ready to send.</p>
            </form>
        </div>
    </section>

    @include('partials.trust-strip')
@endsection
