@extends('layouts.market', ['classic' => true])

@section('title', 'CCTV Kit Builder')
@section('description', 'Choose your indoor and outdoor camera count and get a matched CCTV parts list with cameras, power and accessories.')

@php
    $qualities = [
        ['id' => 'HD', 'title' => 'HD kit', 'text' => 'Budget-friendly. Runs on a 12V power supply with separate power wiring.'],
        ['id' => 'IP', 'title' => 'IP 5MP kit', 'text' => 'Sharper picture. One network cable per camera through a PoE switch.'],
    ];
@endphp

@section('content')
    <div class="wrap py-9 lg:py-12">
        <p class="eyebrow text-muted">Kit Builder</p>
        <h1 class="display mt-2 text-4xl sm:text-5xl">Build your CCTV kit</h1>
        <p class="mb-8 mt-3 max-w-2xl text-lg text-muted">
            Set your camera count and we will match the power supply or PoE switch, plus the small parts that are easy to forget.
        </p>

        <div x-data="kitBuilder" class="grid gap-6 lg:grid-cols-[1fr_1.15fr] lg:gap-8">
            <div class="space-y-5">
                <fieldset class="rounded-xl border border-line bg-white p-5">
                    <legend class="eyebrow px-1 text-muted">Step 1: How many cameras?</legend>
                    <div class="flex items-center justify-between gap-4 border-b border-line py-3">
                        <div>
                            <p class="font-bold">Outdoor</p>
                            <p class="text-sm text-muted">Gate, parking, outer walls</p>
                        </div>
                        <x-qty-stepper value="outdoor" label="'outdoor cameras'" change="setOutdoor(next)" />
                    </div>
                    <div class="flex items-center justify-between gap-4 pt-3">
                        <div>
                            <p class="font-bold">Indoor</p>
                            <p class="text-sm text-muted">Rooms, counter, corridor</p>
                        </div>
                        <x-qty-stepper value="indoor" label="'indoor cameras'" change="setIndoor(next)" />
                    </div>
                    <p x-show="total >= MAX_CAMERAS" x-cloak class="mt-3 text-sm text-muted">For more than 16 cameras, message us for a site plan.</p>
                </fieldset>

                <fieldset class="rounded-xl border border-line bg-white p-5">
                    <legend class="eyebrow px-1 text-muted">Step 2: Choose the system</legend>
                    <div class="mt-1 grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        @foreach ($qualities as $option)
                            <label class="cursor-pointer rounded-lg border-2 p-4 transition-colors has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ink-3"
                                :class="quality === '{{ $option['id'] }}' ? 'border-ink bg-paper' : 'border-line hover:border-muted'">
                                <input type="radio" name="quality" value="{{ $option['id'] }}" x-model="quality" class="sr-only">
                                <span class="flex items-center justify-between font-bold">
                                    {{ $option['title'] }}
                                    <span x-show="quality === '{{ $option['id'] }}'"><x-icon name="check" :size="20" class="text-wa" /></span>
                                </span>
                                <span class="mt-1 block text-sm leading-snug text-muted">{{ $option['text'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>

            <section aria-label="Your kit" class="finder h-fit rounded-xl bg-white p-5 shadow-sm ring-1 ring-line [--finder:var(--color-ink)] sm:p-6">
                <div class="flex items-baseline justify-between gap-3 px-2">
                    <h2 class="display text-2xl">Your kit</h2>
                    <p class="font-mono text-sm text-muted" x-text="`${total} ${total === 1 ? 'camera' : 'cameras'}`"></p>
                </div>

                <p x-show="items.length === 0" x-cloak class="px-2 py-12 text-center text-muted">Add at least one camera to see your kit.</p>

                <div x-show="items.length > 0">
                    <ul class="mt-3 divide-y divide-line px-2">
                        <template x-for="line in items" :key="line.product.slug">
                            <li class="flex items-center gap-3 py-3">
                                <span class="relative h-14 w-14 shrink-0 rounded-lg border border-line bg-white">
                                    <img :src="line.product.image" alt="" class="absolute inset-0 h-full w-full object-contain">
                                </span>
                                <span class="min-w-0 flex-1">
                                    <a :href="`/products/${line.product.slug}`" class="line-clamp-2 text-sm font-semibold leading-snug hover:underline" x-text="line.product.name"></a>
                                    <span class="font-mono text-xs text-muted" x-text="`Qty ${line.qty}`"></span>
                                </span>
                                <span class="font-mono text-sm font-medium" x-text="formatPrice(line.total)"></span>
                            </li>
                        </template>
                    </ul>

                    <div class="mt-2 flex items-baseline justify-between border-t-2 border-ink px-2 pt-3">
                        <span class="font-bold">Parts estimate</span>
                        <span class="font-mono text-2xl font-semibold" x-text="formatPrice(subtotal)"></span>
                    </div>
                    <p class="mt-2 px-2 text-sm leading-snug text-muted">
                        Not included: DVR or NVR, hard disk, wiring and installation. We quote these after hearing about your site.
                    </p>
                    <p x-show="missingParts > 0" class="mt-2 px-2 text-sm font-medium leading-snug text-rec"
                        x-text="`${missingParts} matching ${missingParts === 1 ? 'part is' : 'parts are'} out of stock right now. Ask us for an alternative in your quote.`"></p>

                    <div class="mt-4 grid gap-2.5 px-2 pb-2 sm:grid-cols-2">
                        <button type="button" @click="addKit()" class="btn btn-signal"><x-icon name="cart" :size="19" /> Add kit to cart</button>
                        <a :href="quoteUrl" target="_blank" rel="noreferrer" class="btn btn-wa"><x-icon name="whatsapp" /> Get full quote</a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
