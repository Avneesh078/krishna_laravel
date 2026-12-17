@extends('layouts.panel')

@section('title', 'Dealer orders')
@section('eyebrow', 'Dealer panel · '.$customer->dealerApplication()->number())
@section('heading', 'Your orders')
@section('intro', 'Bulk orders and shop orders placed with +91 '.$customer->phone.'.')

@php
    $box = 'rounded-2xl border border-line bg-white';
    $statusStyles = [
        'new' => 'bg-signal/25 text-ink',
        'confirmed' => 'bg-[#e8efff] text-[#1d4ed8]',
        'delivered' => 'bg-wa/10 text-wa',
        'cancelled' => 'bg-line text-muted',
    ];
    $placed = session('placed');
@endphp

@section('panel')
    @if (is_array($placed))
        <div role="status" class="mb-6 flex flex-col gap-4 rounded-2xl border-2 border-wa/40 bg-white p-5 sm:flex-row sm:items-center">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-wa text-white"><x-icon name="check" :size="24" /></span>
            <div class="flex-1">
                <p class="text-lg font-bold">Order {{ $placed['number'] }} received · {{ format_price($placed['total']) }}</p>
                <p class="text-sm text-muted">We will confirm stock and delivery on WhatsApp. Send us a message to speed it up.</p>
            </div>
            <a href="{{ $placed['whatsapp'] }}" target="_blank" rel="noreferrer" class="btn btn-wa shrink-0"><x-icon name="whatsapp" :size="18" /> Send on WhatsApp</a>
        </div>
    @endif

    <div class="flex items-end justify-between gap-4">
        <h2 class="display text-2xl">All orders</h2>
        <a href="{{ route('dealer.prices') }}" class="btn btn-signal !min-h-10 text-sm">New bulk order</a>
    </div>
    @if ($orders->isEmpty())
        <p class="{{ $box }} mt-4 p-8 text-center text-muted">No orders yet.</p>
    @else
        @include('partials.order-list', ['orders' => $orders, 'box' => $box, 'statusStyles' => $statusStyles])
    @endif
@endsection
