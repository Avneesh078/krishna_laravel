@extends('layouts.market', ['classic' => true])

@use('App\Models\Order')

@section('title', 'Track your order')
@section('robots', 'noindex')

@php
    $steps = ['new' => 'Received', 'confirmed' => 'Confirmed', 'delivered' => 'Completed'];
    $reached = $order ? array_search($order->status, array_keys($steps), true) : false;
@endphp

@section('content')
    <div class="wrap max-w-2xl py-9 lg:py-12">
        <h1 class="display text-4xl">Track your order</h1>
        <p class="mt-2 text-lg text-muted">Enter the order number from your WhatsApp message and the mobile number you ordered with.</p>

        <form action="{{ route('track') }}" class="mt-6 grid gap-3 rounded-xl border border-line bg-white p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <label class="block">
                <span class="mb-1.5 block font-semibold">Order number</span>
                <input name="order" required value="{{ $number }}" placeholder="KE0012" autocapitalize="characters" class="field font-mono">
            </label>
            <label class="block">
                <span class="mb-1.5 block font-semibold">Mobile number</span>
                <input name="phone" type="tel" inputmode="tel" autocomplete="tel" required value="{{ $phone }}" class="field font-mono">
            </label>
            <button type="submit" class="btn btn-ink">Check status</button>
        </form>

        @if ($error)
            <p role="alert" class="mt-5 rounded-lg bg-rec/10 px-4 py-3 font-medium text-rec">{{ $error }}</p>
        @endif

        @if ($order)
            <section class="mt-6 rounded-xl border border-line bg-white p-5 sm:p-6" aria-labelledby="order-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="eyebrow text-muted">Order</p>
                        <h2 id="order-heading" class="font-mono text-2xl font-semibold">{{ $order->number() }}</h2>
                        <p class="text-sm text-muted">Placed {{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}</p>
                    </div>
                    <p class="font-mono text-2xl font-semibold">{{ format_price($order->subtotal) }}</p>
                </div>

                @if ($order->status === 'cancelled')
                    <p class="mt-5 rounded-lg bg-line/60 px-4 py-3 font-semibold">{{ Order::STATUS_TEXT['cancelled'] }}</p>
                @else
                    <ol class="mt-6 grid grid-cols-3 gap-2" aria-label="Order progress">
                        @foreach ($steps as $key => $label)
                            @php($done = $loop->index <= $reached)
                            <li class="text-center" @if ($order->status === $key) aria-current="step" @endif>
                                <span class="block h-2 rounded-full {{ $done ? 'bg-wa' : 'bg-line' }}"></span>
                                <span class="mt-2 block text-sm font-semibold {{ $done ? 'text-ink' : 'text-muted' }}">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-4 font-semibold">{{ Order::STATUS_TEXT[$order->status] }}</p>
                @endif

                <p class="mt-4 text-sm text-muted">{{ Order::METHOD_LABELS[$order->method] ?? $order->method }}</p>
                <ul class="mt-3 divide-y divide-line rounded-lg border border-line text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 px-3 py-2">
                            <span>{{ $item->qty }} × {{ $item->product_name }}</span>
                            <span class="shrink-0 font-mono">{{ format_price($item->unit_price * $item->qty) }}</span>
                        </li>
                    @endforeach
                </ul>

                <a href="{{ wa('order_question', ['sections' => ['📦 Order' => ['Order no.' => $order->number(), 'Placed on' => $order->created_at?->format('d M Y'), 'Total' => format_price($order->subtotal), 'Status' => ucfirst($order->status)]], 'link' => null]) }}" target="_blank" rel="noreferrer" class="btn btn-wa mt-5 w-full">
                    <x-icon name="whatsapp" /> Ask about this order
                </a>
            </section>
        @endif
    </div>
@endsection
