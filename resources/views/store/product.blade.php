@extends('layouts.market', ['classic' => true])

@section('title', $product->name)
@section('description', $product->summary)

@php
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'brand' => ['@type' => 'Brand', 'name' => $product->brand],
        'description' => $product->summary,
        'image' => array_map(fn ($image) => url(image_path($image)), $product->images),
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'INR',
            'price' => $product->price,
            'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ],
    ];

    $images = $product->images;
    $count = count($images) + ($product->video ? 1 : 0);
    $off = $product->discount();
    $isSecurity = ($speciality->key ?? null) === 'cctv';
    $categoryLabel = $catalog->categoryLabel($product->category);

    // Breadcrumb: Home › speciality › type › product.
    $typeKey = $speciality ? ($speciality->typeOf[$product->slug] ?? null) : null;
    $type = $speciality?->types->firstWhere('key', $typeKey);
    $crumbs = [['Home', '/']];
    if ($speciality) {
        $crumbs[] = [$speciality->title, $speciality->href];
        if ($type) {
            $crumbs[] = [$type->label, $speciality->href.'?'.http_build_query(['type' => [$type->key]]).'#products'];
        }
    } else {
        $crumbs[] = ['Products', '/shop'];
        $crumbs[] = [$categoryLabel, '/shop?category='.$product->category];
    }

    $badge = $product->featured ? ['Best Seller', 'bg-wa'] : ($off >= 20 ? ['Best Deal', 'bg-rec'] : null);
    $chips = array_values(array_filter([
        $product->connection_type ? $product->connection_type.' '.($isSecurity ? 'CCTV' : '') : null,
        $categoryLabel,
    ]));
    $brandUrl = in_array($product->brand, ['Generic', 'Other brands', null, ''], true)
        ? '/shop?'.http_build_query(['brand' => $product->brand])
        : route('brand', make_slug($product->brand));
    $ownSale = ! $product->seller || $product->seller === config('site.name');

    $ask = fn (string $template) => wa_product($template, $product);
    // Buy button: the quantity and total change in the browser, so they are tokens here.
    $buyText = \App\Support\WaMessage::template($product->in_stock ? 'product_buy' : 'product_restock', [
        'sections' => [
            '📦 Product' => ['Product' => $product->name, 'Brand' => $product->brand, 'Price' => format_price($product->price).($product->mrp > $product->price ? ' (MRP '.format_price($product->mrp).')' : '')],
            ...($product->in_stock ? ['🛒 Order' => ['Quantity' => '__QTY__', 'Estimated total' => '__TOTAL__']] : []),
        ],
        'link' => route('product', $product->slug),
    ])->text();
    $quickLinks = $isSecurity
        ? [
            ['icon' => 'calendar', 'label' => 'Book Free Site Visit', 'href' => $ask('product_visit'), 'external' => true],
            ['icon' => 'camera', 'label' => 'Add to CCTV Kit', 'href' => '/kit-builder', 'external' => false],
            ['icon' => 'users', 'label' => 'Bulk Quote', 'href' => $ask('product_bulk'), 'external' => true],
        ]
        : [
            ['icon' => 'headset', 'label' => 'Ask an Expert', 'href' => $ask('product_help'), 'external' => true],
            ['icon' => 'wrench', 'label' => 'Setup & Repair', 'href' => '/services', 'external' => false],
            ['icon' => 'users', 'label' => 'Bulk Quote', 'href' => $ask('product_bulk'), 'external' => true],
        ];

    $recorder = match ($product->connection_type) {
        'HD' => ['DVR Compatible', 'Works with HD DVR recorders'],
        'IP' => ['NVR Compatible', 'Works with IP NVR recorders'],
        default => null,
    };
    $perks = array_values(array_filter([
        ['icon' => 'truck', 'title' => 'Fast Delivery', 'text' => 'Pickup or delivery in '.config('site.city')],
        $isSecurity
            ? ['icon' => 'wrench', 'title' => 'Pro Installation', 'text' => 'Add fitting at checkout']
            : ['icon' => 'wrench', 'title' => 'Setup Help', 'text' => 'We help you set it up'],
        ['icon' => 'shield', 'title' => 'Genuine Product', 'text' => 'Warranty as per brand'],
        $recorder
            ? ['icon' => 'monitor', 'title' => $recorder[0], 'text' => $recorder[1]]
            : ['icon' => 'headset', 'title' => 'Expert Advice', 'text' => 'Ask us before you buy'],
    ]));

    $tabs = ['description' => 'Description', 'specifications' => 'Specifications', 'support' => 'Installation & Support'];
    $support = $isSecurity
        ? [
            'Site survey to plan camera positions and cable routes',
            'Neat fitting of cameras, recorder, power supply and cabling',
            'Mobile app setup so you can watch live view from your phone',
            'Repair and service visits after installation',
        ]
        : [
            'Help choosing the right model for your device',
            'Setup and testing at our shop in '.config('site.city'),
            'Computer, laptop and printer service and repair',
            'Bulk and dealer pricing on request',
        ];
    // Tag on each "Complete your setup" item: its type when the speciality has one category, else its category.
    $tagOf = fn ($item) => $speciality && $speciality->categories->count() === 1
        ? ($speciality->types->firstWhere('key', $speciality->typeOf[$item->slug] ?? null)?->label ?? $catalog->categoryLabel($item->category))
        : $catalog->categoryLabel($item->category);
    $box = 'rounded-xl border border-line bg-white';
@endphp

@push('head')
    <meta property="og:image" content="{{ url($product->image()) }}">
    <script type="application/ld+json">@json($jsonLd)</script>
@endpush

@section('content')
    <div class="pb-20 lg:pb-0">
        <div class="wrap py-5 lg:py-8">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="mb-4 text-sm text-muted">
                <ol class="flex flex-wrap items-center gap-x-1.5">
                    @foreach ($crumbs as [$label, $href])
                        <li class="flex items-center gap-1.5">
                            <a href="{{ $href }}" class="inline-block py-1.5 hover:text-ink hover:underline">{{ $label }}</a>
                            <span aria-hidden="true">›</span>
                        </li>
                    @endforeach
                    <li aria-current="page" class="py-1.5 font-semibold text-ink">{{ $product->name }}</li>
                </ol>
            </nav>

            <div class="grid gap-7 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-10">
                {{-- Gallery: photos, then the video when there is one. --}}
                <div class="min-w-0" x-data="gallery">
                    <div class="relative aspect-square overflow-hidden {{ $box }}">
                        @foreach ($images as $index => $image)
                            <img src="{{ image_path($image) }}" alt="{{ $product->name }}, photo {{ $index + 1 }} of {{ count($images) }}"
                                @if ($index > 0) x-cloak @endif x-show="active === {{ $index }}" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                class="absolute inset-0 h-full w-full object-contain p-6">
                        @endforeach
                        @if ($product->video)
                            <template x-if="active === {{ count($images) }}">
                                <x-video-tile :file="$product->video" :title="$product->name.' video'" class="h-full" />
                            </template>
                        @endif
                        @if ($badge)
                            <span class="absolute left-4 top-4 rounded-md {{ $badge[1] }} px-2.5 py-1 text-xs font-bold text-white">{{ $badge[0] }}</span>
                        @endif
                    </div>
                    @if ($count > 1)
                        <ul class="mt-3 grid grid-cols-4 gap-2 sm:gap-3">
                            @foreach ($images as $index => $image)
                                <li>
                                    <button type="button" @click="active = {{ $index }}" aria-label="Show photo {{ $index + 1 }}" :aria-current="active === {{ $index }}"
                                        class="relative block aspect-square w-full overflow-hidden rounded-lg border-2 bg-white"
                                        :class="active === {{ $index }} ? 'border-[#1d4ed8]' : 'border-line hover:border-muted'">
                                        <img src="{{ image_path($image) }}" alt="" class="absolute inset-0 h-full w-full object-contain p-1.5">
                                    </button>
                                </li>
                            @endforeach
                            @if ($product->video)
                                <li>
                                    <button type="button" @click="active = {{ count($images) }}" aria-label="Play product video" :aria-current="active === {{ count($images) }}"
                                        class="relative grid aspect-square w-full place-items-center overflow-hidden rounded-lg border-2 bg-ink text-signal"
                                        :class="active === {{ count($images) }} ? 'border-signal' : 'border-line'">
                                        <span class="flex flex-col items-center"><x-icon name="play" :size="22" /><span class="eyebrow !text-[0.55rem]">Video</span></span>
                                    </button>
                                </li>
                            @endif
                        </ul>
                    @endif
                </div>

                {{-- Details and buy box --}}
                <div class="min-w-0">
                    <ul class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        @if ($product->brand)
                            {{-- Brand legend: opens every product of this brand. --}}
                            <li>
                                <a href="{{ $brandUrl }}" title="See all {{ $product->brand }} products"
                                    class="group inline-flex items-center gap-1.5 rounded-full border border-[#1d4ed8]/30 bg-white py-1 pl-1 pr-3 text-[#1d4ed8] transition-colors hover:bg-[#1d4ed8] hover:text-white">
                                    <span class="grid h-5 w-5 place-items-center rounded-full bg-[#1d4ed8] text-[0.65rem] font-bold text-white group-hover:bg-white group-hover:text-[#1d4ed8]">{{ mb_strtoupper(mb_substr($product->brand, 0, 1)) }}</span>
                                    <span class="text-sm font-bold">{{ $product->brand }}</span>
                                    <span class="font-medium opacity-80">· All products →</span>
                                </a>
                            </li>
                        @endif
                        @foreach ($chips as $index => $chip)
                            <li class="rounded-md px-2.5 py-1 {{ $index === 0 && $product->connection_type ? 'bg-[#e8efff] text-[#1d4ed8]' : 'bg-paper text-muted' }}">{{ trim($chip) }}</li>
                        @endforeach
                    </ul>
                    <h1 class="display mt-3 text-3xl sm:text-4xl">{{ $product->name }}</h1>
                    <p class="mt-2 leading-relaxed text-muted">{{ $product->summary }}</p>

                    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2">
                        <span class="font-mono text-3xl font-bold text-ink-3 sm:text-[2.1rem]">{{ format_price($product->price) }}</span>
                        @if ($off > 0)
                            <s class="font-mono text-lg text-muted">{{ format_price($product->mrp) }}</s>
                            <span class="rounded-md bg-rec px-2 py-0.5 text-sm font-bold text-white">{{ $off }}% OFF</span>
                        @endif
                        @if ($product->in_stock)
                            <span class="rounded-full bg-wa/10 px-3 py-0.5 text-sm font-semibold text-wa">● In Stock</span>
                        @else
                            <span class="rounded-full bg-rec/10 px-3 py-0.5 text-sm font-semibold text-rec">Out of Stock</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-muted">
                        {{ $product->in_stock ? 'Final price and stock confirmed on WhatsApp before you pay'.($isSecurity ? ' · Installation available' : '') : 'Message us and we will tell you when it is back.' }}
                    </p>

                    @if (count($product->highlights) > 0)
                        <ul class="mt-5 space-y-2 rounded-xl border border-[#dbe5fb] bg-[#f3f7ff] p-4">
                            @foreach ($product->highlights as $highlight)
                                <li class="flex gap-2.5 text-[0.95rem]"><x-icon name="check" :size="19" class="mt-0.5 shrink-0 text-wa" /> {{ $highlight }}</li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- Buy box --}}
                    <div class="mt-5" x-data="buyBox(@js($product->slug), @js($product->price), @js($buyText))">
                        <div class="flex flex-wrap items-center gap-3">
                            @if ($product->in_stock)
                                <x-qty-stepper value="qty" min="1" :label="\Illuminate\Support\Js::from($product->name)->toHtml()" change="qty = Math.max(1, next)" />
                                <button type="button" @click="addToCart()" class="btn btn-signal min-w-40 flex-1">
                                    <x-icon name="cart" :size="19" /> Add to Cart
                                </button>
                            @endif
                            <a :href="whatsappUrl(message)" href="{{ $ask('product_question') }}" target="_blank" rel="noreferrer"
                                class="btn btn-wa min-w-40 flex-1">
                                <x-icon name="whatsapp" /> {{ $product->in_stock ? 'Buy on WhatsApp' : 'Ask when it is back' }}
                            </a>
                        </div>

                        {{-- Keeps the price and action in reach on phones once the main button scrolls away. --}}
                        <div class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between gap-3 border-t border-line bg-white px-4 py-2.5 lg:hidden">
                            <span class="font-mono text-lg font-semibold">{{ format_price($product->price) }}</span>
                            @if ($product->in_stock)
                                <button type="button" @click="addToCart()" class="btn btn-signal flex-1"><x-icon name="cart" :size="19" /> Add to cart</button>
                            @else
                                <span class="font-semibold text-rec">Out of stock</span>
                            @endif
                        </div>
                    </div>

                    {{-- Seller. Not a link yet: it will open the seller's profile once seller pages exist. --}}
                    <div class="mt-4 flex items-center gap-3 {{ $box }} p-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-signal"><x-icon name="store" :size="20" /></span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <p class="text-xs text-muted">Sold by</p>
                            <p class="truncate font-bold">{{ $product->sellerName() }}</p>
                        </div>
                        @if ($ownSale)
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-wa/10 px-2.5 py-1 text-xs font-semibold text-wa">
                                <x-icon name="check" :size="14" /> Verified · {{ config('site.city') }}
                            </span>
                        @endif
                    </div>

                    <ul class="mt-4 grid grid-cols-3 gap-2 text-center text-xs font-semibold sm:text-sm">
                        @foreach ($quickLinks as $link)
                            <li>
                                <a href="{{ $link['href'] }}" @if ($link['external']) target="_blank" rel="noreferrer" @endif
                                    class="flex h-full flex-col items-center justify-center gap-1 rounded-lg border border-line bg-white px-2 py-2.5 transition-colors hover:border-ink-3 hover:text-ink-3 sm:flex-row sm:gap-2">
                                    <x-icon :name="$link['icon']" :size="17" class="shrink-0 text-ink-3" /> {{ $link['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <ul class="mt-4 grid grid-cols-2 gap-3">
                        @foreach ($perks as $perk)
                            <li class="flex items-center gap-3 {{ $box }} p-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#e8efff] text-[#1d4ed8]"><x-icon :name="$perk['icon']" :size="19" /></span>
                                <span class="min-w-0 leading-tight">
                                    <span class="block text-sm font-bold">{{ $perk['title'] }}</span>
                                    <span class="block text-xs text-muted">{{ $perk['text'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Tabs --}}
            <section class="mt-10 lg:mt-14" x-data="{ tab: 'description' }">
                <div role="tablist" aria-label="Product information" class="flex gap-1 overflow-x-auto border-b border-line">
                    @foreach ($tabs as $key => $label)
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" @click="tab = '{{ $key }}'"
                            :aria-selected="tab === '{{ $key }}'" @if ($key === 'description') aria-selected="true" @endif
                            class="-mb-px shrink-0 border-b-2 px-4 py-3 text-sm font-semibold transition-colors sm:text-base"
                            :class="tab === '{{ $key }}' ? 'border-[#1d4ed8] text-[#1d4ed8]' : 'border-transparent text-muted hover:text-ink'">{{ $label }}</button>
                    @endforeach
                </div>

                {{-- Description: overview and setup on the left, specifications on the right. --}}
                <div id="panel-description" role="tabpanel" aria-labelledby="tab-description" x-show="tab === 'description'"
                    class="grid gap-8 pt-7 {{ count($product->specs) > 0 ? 'lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]' : '' }}">
                    <div class="min-w-0">
                        <h2 class="text-xl font-bold">Product Overview</h2>
                        <p class="mt-3 leading-relaxed text-muted">{{ $product->summary }}</p>
                        @if (count($product->highlights) > 0)
                            <p class="mt-3 leading-relaxed text-muted">
                                Key features: {{ implode('; ', array_map(fn ($line) => rtrim($line, '.'), $product->highlights)) }}.
                            </p>
                        @endif
                        <p class="mt-3 leading-relaxed text-muted">
                            Every product is sold from LookOn by Krishna Enterprises in {{ config('site.city') }}{{ $isSecurity ? ' and can be professionally installed by our team, with cable routing, recorder setup and mobile app view' : ', and our team can help you set it up' }}.
                        </p>

                        @if ($setup->isNotEmpty())
                            <h2 class="mt-8 text-xl font-bold">Complete Your Setup</h2>
                            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($setup as $item)
                                    <li class="{{ $box }} flex flex-col p-3 transition-shadow hover:shadow-lg hover:shadow-ink/10">
                                        <a href="/products/{{ $item->slug }}" class="flex flex-1 flex-col">
                                            <span class="self-start rounded bg-[#e8efff] px-2 py-0.5 text-[0.7rem] font-semibold text-[#1d4ed8]">{{ $tagOf($item) }}</span>
                                            <img src="{{ $item->image() }}" alt="" loading="lazy" class="mx-auto my-3 h-24 w-full object-contain">
                                            <span class="line-clamp-2 text-sm font-semibold">{{ $item->name }}</span>
                                            <span class="mt-1 font-mono font-bold text-ink-3">{{ format_price($item->price) }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @if (count($product->specs) > 0)
                        <div class="min-w-0">
                            <div class="{{ $box }} p-5">
                                <h2 class="text-xl font-bold">Specifications</h2>
                                <table class="mt-3 w-full text-left text-sm">
                                    <tbody>
                                        @foreach ($product->specs as [$label, $value])
                                            <tr class="border-b border-line last:border-0">
                                                <th scope="row" class="w-2/5 py-2.5 pr-3 font-medium text-muted">{{ $label }}</th>
                                                <td class="py-2.5 text-right font-semibold">{{ $value }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <a href="{{ $ask('product_spec') }}" target="_blank" rel="noreferrer"
                                    class="btn mt-4 w-full border border-line bg-white hover:border-ink-3">
                                    <x-icon name="whatsapp" :size="18" /> Get Full Spec Sheet
                                </a>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Specifications on their own --}}
                <div id="panel-specifications" role="tabpanel" aria-labelledby="tab-specifications" x-cloak x-show="tab === 'specifications'" class="pt-7">
                    @if (count($product->specs) > 0)
                        <table class="{{ $box }} w-full max-w-3xl overflow-hidden text-left">
                            <tbody>
                                @foreach ($product->specs as [$label, $value])
                                    <tr class="border-b border-line last:border-0">
                                        <th scope="row" class="w-2/5 px-4 py-3 font-medium text-muted">{{ $label }}</th>
                                        <td class="px-4 py-3 font-semibold">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-muted">Ask us on WhatsApp for the full specifications of this product.</p>
                    @endif
                </div>

                {{-- Installation and support --}}
                <div id="panel-support" role="tabpanel" aria-labelledby="tab-support" x-cloak x-show="tab === 'support'" class="pt-7">
                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
                        <div>
                            <h2 class="text-xl font-bold">{{ $isSecurity ? 'Installation by our team' : 'Help from our team' }}</h2>
                            <ul class="mt-4 space-y-2.5">
                                @foreach ($support as $line)
                                    <li class="flex gap-2.5"><x-icon name="check" :size="19" class="mt-0.5 shrink-0 text-wa" /> {{ $line }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="{{ $box }} p-5">
                            <h3 class="font-bold">Need help with this product?</h3>
                            <p class="mt-1 text-sm text-muted">Call or WhatsApp us and we will guide you.</p>
                            <div class="mt-4 flex flex-col gap-2">
                                <a href="{{ $ask('product_help') }}" target="_blank" rel="noreferrer" class="btn btn-wa"><x-icon name="whatsapp" /> WhatsApp us</a>
                                <a href="/services" class="btn btn-ink"><x-icon name="wrench" :size="18" /> See our services</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- More from this category --}}
            @if ($related->isNotEmpty())
                <section class="mt-12 lg:mt-16">
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <h2 class="display text-2xl sm:text-3xl">More in {{ $speciality->title ?? $categoryLabel }}</h2>
                            <p class="mt-1 text-sm text-muted">Customers also viewed</p>
                        </div>
                        <a href="{{ $speciality->href ?? '/shop' }}" class="shrink-0 py-2 font-semibold text-[#1d4ed8] hover:underline">View All →</a>
                    </div>
                    <ul class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                        @foreach ($related as $item)
                            <li><x-product-card :product="$item" :badge="$loop->first && $item->featured ? 'Popular' : null" /></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        @include('partials.trust-strip')
    </div>
@endsection
