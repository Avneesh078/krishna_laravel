@extends('layouts.panel')

@section('title', 'Dealer prices')
@section('eyebrow', 'Dealer panel · '.$application->number())
@section('heading', 'Dealer prices & bulk order')
@section('intro', 'Enter quantities, check the total and send the order. We confirm stock and delivery on WhatsApp.')

@php
    $box = 'rounded-2xl border border-line bg-white';
    // Dealer price for each product the dealer can order, for the live total.
    $prices = $groups->flatMap(fn ($group) => $group->products)->filter->in_stock
        ->mapWithKeys(fn ($product) => [$product->slug => $product->dealerPrice()]);
    $oldQty = collect((array) old('qty', []))->filter(fn ($qty) => is_string($qty) && ctype_digit($qty) && (int) $qty > 0)->map(fn ($qty) => (int) $qty);
    $method = old('method', 'pickup');
    // A real dealer price below the store price.
    $saves = fn ($product) => $product->dealer_price && $product->dealer_price < $product->price;
@endphp

@section('panel')
    <form method="POST" action="{{ route('dealer.orders.store') }}" x-data="dealerOrder(@js($prices), @js($oldQty), @js($q))" @submit="if (! count) { $event.preventDefault(); empty = true }">
        @csrf
        @if (session('orderError'))
            <p role="alert" class="mb-5 rounded-lg border border-rec/30 bg-rec/5 px-4 py-3 font-semibold text-rec">{{ session('orderError') }}</p>
        @endif

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <label class="relative block sm:w-80">
                <span class="sr-only">Search products</span>
                <x-icon name="search" :size="18" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" x-model="q" placeholder="Search name or brand" class="field !pl-10">
            </label>
            <p class="text-sm text-muted"><span class="font-semibold text-ink">Dealer price</span> is what you pay. Big quantities? Ask the dealer desk for a rate.</p>
        </div>

        @foreach ($groups as $group)
            <section class="mt-6" x-show="groupVisible($el)">
                <h2 class="flex items-center gap-2 text-lg font-bold"><x-icon :name="$group->icon" :size="20" class="text-ink-3" /> {{ $group->title }}</h2>
                <div class="{{ $box }} mt-3 overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="hidden bg-paper text-left text-xs uppercase tracking-wide text-muted md:table-header-group">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold">Product</th>
                                <th class="px-3 py-2.5 text-right font-semibold">MRP</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Store price</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Dealer price</th>
                                <th class="w-36 px-4 py-2.5 text-right font-semibold">Quantity</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($group->products as $product)
                                <tr data-search="{{ mb_strtolower($product->name.' '.$product->brand) }}" x-show="matches($el)"
                                    class="flex flex-wrap items-center gap-x-3 gap-y-2 p-4 md:table-row md:p-0 {{ $product->in_stock ? '' : 'opacity-60' }}">
                                    <td class="flex w-full min-w-0 items-center gap-3 md:w-auto md:px-4 md:py-3">
                                        <img src="{{ $product->image() }}" alt="" loading="lazy" class="h-12 w-12 shrink-0 rounded-lg bg-paper object-contain mix-blend-multiply">
                                        <span class="min-w-0">
                                            <a href="/products/{{ $product->slug }}" target="_blank" class="block font-semibold leading-snug hover:underline">{{ $product->name }}</a>
                                            <span class="text-xs text-muted">{{ $product->brand }}@unless ($product->in_stock) · <span class="font-semibold text-rec">Out of stock</span>@endunless</span>
                                        </span>
                                    </td>
                                    <td class="hidden px-3 text-right font-mono text-muted md:table-cell">{{ $product->mrp ? format_price($product->mrp) : '—' }}</td>
                                    <td class="font-mono text-muted md:px-3 md:text-right"><span class="md:hidden">Store </span><span class="{{ $saves($product) ? 'line-through' : '' }}">{{ format_price($product->price) }}</span></td>
                                    <td class="font-mono md:px-3 md:text-right">
                                        <span class="text-base font-bold text-ink-3">{{ format_price($product->dealerPrice()) }}</span>
                                        @if ($saves($product))
                                            <span class="block text-xs font-sans font-semibold text-wa">Save {{ format_price($product->price - $product->dealer_price) }}</span>
                                        @else
                                            <span class="block font-sans text-xs text-muted">Ask for bulk rate</span>
                                        @endif
                                    </td>
                                    <td class="ml-auto md:px-4 md:text-right">
                                        @if ($product->in_stock)
                                            <label class="sr-only" for="qty-{{ $product->slug }}">Quantity of {{ $product->name }}</label>
                                            <input id="qty-{{ $product->slug }}" name="qty[{{ $product->slug }}]" type="number" min="0" max="{{ \App\Http\Controllers\DealerPanelController::MAX_QTY }}" inputmode="numeric"
                                                x-model.number="qty[@js($product->slug)]" placeholder="0" class="field !min-h-10 w-24 text-right font-mono">
                                        @else
                                            <span class="text-xs text-muted">Not available</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
        <p x-cloak x-show="noMatches" class="{{ $box }} mt-6 p-8 text-center text-muted">No product matches “<span x-text="q"></span>”.</p>

        {{-- Order details and total --}}
        <section id="order-box" class="{{ $box }} mt-8 mb-20 scroll-mt-24 p-5 lg:mb-0 shadow-xl shadow-ink/10 lg:sticky lg:bottom-3 lg:z-20">
            <div class="grid gap-4 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                <fieldset>
                    <legend class="mb-1.5 text-sm font-semibold">How do you want it?</legend>
                    <div class="flex gap-2">
                        @foreach (['pickup' => 'Pick up from shop', 'delivery' => 'Delivery'] as $value => $label)
                            <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border-[1.5px] px-3 py-2 text-sm font-semibold"
                                :class="method === @js($value) ? 'border-ink bg-paper' : 'border-line'">
                                <input type="radio" name="method" value="{{ $value }}" x-model="method" @checked($method === $value) class="accent-[#071b3f]"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <textarea x-show="method === 'delivery'" x-cloak name="address" rows="2" maxlength="500" placeholder="Delivery address"
                        class="field mt-2">{{ old('address', $application->address) }}</textarea>
                </fieldset>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Note <span class="font-normal text-muted">(optional)</span></span>
                    <input name="note" maxlength="500" value="{{ old('note') }}" placeholder="e.g. need by Saturday" class="field">
                </label>
                <div class="flex items-center gap-4 lg:flex-col lg:items-end lg:gap-2">
                    <p class="text-right">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-muted"><span x-text="count">0</span> products · <span x-text="units">0</span> pcs</span>
                        <span class="font-mono text-2xl font-bold text-ink-3" x-text="money(total)">₹0</span>
                    </p>
                    <button type="submit" class="btn btn-signal ml-auto lg:ml-0">Send order <x-icon name="arrow" :size="17" /></button>
                </div>
            </div>
            <p x-cloak x-show="empty && ! count" role="alert" class="mt-3 text-sm font-semibold text-rec">Enter a quantity for at least one product.</p>
        </section>

        {{-- Phones: the total stays in view while scrolling the list. --}}
        <div x-cloak x-show="count > 0" class="fixed inset-x-0 bottom-0 z-30 flex items-center gap-3 border-t border-line bg-white px-4 py-3 shadow-[0_-8px_24px_rgb(7_27_63/0.08)] lg:hidden">
            <p class="flex-1">
                <span class="block text-xs font-semibold uppercase tracking-wide text-muted"><span x-text="count"></span> products · <span x-text="units"></span> pcs</span>
                <span class="font-mono text-xl font-bold text-ink-3" x-text="money(total)"></span>
            </p>
            <a href="#order-box" class="btn btn-signal !min-h-11 text-sm">Review order</a>
        </div>
    </form>
@endsection
