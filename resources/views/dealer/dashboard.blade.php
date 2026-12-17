@extends('layouts.panel')

@section('title', 'Dealer panel')
@section('eyebrow', 'Dealer panel · '.$application->number())
@section('heading', $application->business_name)
@section('intro', 'Dealer prices, bulk orders and your order status.')

@php
    $box = 'rounded-2xl border border-line bg-white';
    $statusStyles = [
        'new' => 'bg-signal/25 text-ink',
        'confirmed' => 'bg-[#e8efff] text-[#1d4ed8]',
        'delivered' => 'bg-wa/10 text-wa',
        'cancelled' => 'bg-line text-muted',
    ];
    $phone = config('site.phones')[1] ?? config('site.phones')[0];
@endphp

@section('panel')
    <div class="grid gap-6 lg:grid-cols-[1fr_21rem]">
        <div class="space-y-6">
            <ul class="grid gap-3 sm:grid-cols-3">
                @foreach ($stats as $stat)
                    <li class="{{ $box }} p-5">
                        <p class="font-mono text-3xl font-bold text-ink-3">{{ $stat['value'] }}</p>
                        <p class="mt-1 text-sm font-semibold text-muted">{{ $stat['label'] }}</p>
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('dealer.prices') }}" class="on-ink group flex items-center gap-5 overflow-hidden rounded-2xl bg-ink p-6 text-white">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-signal text-ink"><x-icon name="tag" :size="26" /></span>
                <span class="flex-1">
                    <span class="block text-xl font-bold">Dealer prices &amp; bulk order</span>
                    <span class="mt-1 block text-sm text-white/75">See your price on every product, enter quantities and send one order.</span>
                </span>
                <x-icon name="arrow" :size="22" class="text-signal transition-transform group-hover:translate-x-1" />
            </a>

            <section>
                <div class="flex items-end justify-between gap-4">
                    <h2 class="display text-2xl">Recent orders</h2>
                    <a href="{{ route('dealer.orders') }}" class="py-1 text-sm font-semibold text-[#1d4ed8] hover:underline">All orders →</a>
                </div>
                @if ($orders->isEmpty())
                    <p class="{{ $box }} mt-4 p-8 text-center text-muted">No orders yet. Your first bulk order will show here.</p>
                @else
                    @include('partials.order-list', ['orders' => $orders, 'box' => $box, 'statusStyles' => $statusStyles])
                @endif
            </section>
        </div>

        <aside class="space-y-5">
            <section class="{{ $box }} p-5">
                <p class="flex items-center gap-2 font-bold"><x-icon name="store" :size="18" /> Your dealer details</p>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-muted">Dealer no.</dt><dd class="font-mono font-semibold">{{ $application->number() }}</dd></div>
                    <div><dt class="text-muted">Owner</dt><dd class="font-semibold">{{ $application->owner_name }}</dd></div>
                    <div><dt class="text-muted">Business type</dt><dd class="font-semibold">{{ $application->business_type }}</dd></div>
                    @if ($application->gstin)
                        <div><dt class="text-muted">GST number</dt><dd class="font-mono font-semibold">{{ $application->gstin }}</dd></div>
                    @endif
                    <div><dt class="text-muted">City</dt><dd class="font-semibold">{{ $application->city }}</dd></div>
                    <div>
                        <dt class="text-muted">Categories</dt>
                        <dd class="mt-1 flex flex-wrap gap-1.5">
                            @foreach ($application->categoryLines() as $line)
                                <span class="rounded-md bg-paper px-2 py-0.5 text-xs font-semibold">{{ $line }}</span>
                            @endforeach
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="{{ $box }} p-5">
                <p class="font-bold">Dealer desk</p>
                <p class="mt-1 text-sm text-muted">For rates on big quantities, stock and project quotes.</p>
                <div class="mt-4 space-y-2">
                    <a href="{{ wa('dealer_desk', ['sections' => ['🏢 Dealer' => ['Business' => $application->business_name, 'Dealer no.' => $application->number(), 'City' => $application->city]], 'link' => null]) }}" target="_blank" rel="noreferrer" class="btn btn-wa w-full text-sm">
                        <x-icon name="whatsapp" :size="17" /> WhatsApp dealer desk
                    </a>
                    <a href="tel:{{ $phone['tel'] }}" class="btn btn-ghost w-full text-sm"><x-icon name="phone" :size="17" /> Call {{ $phone['label'] }}</a>
                </div>
            </section>
        </aside>
    </div>
@endsection
