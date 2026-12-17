{{-- A printable order receipt. Opens in a new tab; press Print or save as PDF. --}}
@extends('layouts.admin-bare')

@use('App\Models\Order')

@php
    $site = config('site');
    $number = $order->number();
@endphp

@section('title', "Receipt {$number}")

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-8 print:max-w-none print:p-0">
        <div class="mb-5 flex justify-end gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="btn btn-ink">Print / save as PDF</button>
            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-ghost">Back to order</a>
        </div>

        <article class="rounded-xl border border-line bg-white p-6 sm:p-8 print:rounded-none print:border-0 print:p-0">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b-2 border-ink pb-5">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-ink text-signal print:[print-color-adjust:exact]"><x-k-mark class="w-6" /></span>
                    <div class="text-sm leading-snug">
                        <p class="text-lg font-extrabold">{{ $site['full_name'] }}</p>
                        <p>{{ $site['address']['line1'] }}, {{ $site['address']['line2'] }}</p>
                        <p>{{ $site['address']['line3'] }}</p>
                        <p>{{ implode(' · ', array_column($site['phones'], 'label')) }}</p>
                    </div>
                </div>
                <div class="shrink-0 text-sm sm:text-right">
                    <p class="eyebrow text-muted">Order receipt</p>
                    <p class="font-mono text-xl font-semibold">{{ $number }}</p>
                    <p>{{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y') }}</p>
                    <p class="capitalize">Status: {{ $order->status }}</p>
                </div>
            </header>

            <section class="grid gap-4 py-5 text-sm sm:grid-cols-2">
                <div>
                    <p class="eyebrow text-muted">Customer</p>
                    <p class="mt-1 font-semibold">{{ $order->customer_name }}</p>
                    <p class="font-mono">{{ $order->phone }}</p>
                    @if ($order->address)
                        <p class="mt-1 whitespace-pre-line">{{ $order->address }}</p>
                    @endif
                </div>
                <div>
                    <p class="eyebrow text-muted">Method</p>
                    <p class="mt-1">{{ Order::METHOD_LABELS[$order->method] ?? $order->method }}</p>
                    @if ($order->note)
                        <p class="mt-2 text-muted">Note: {{ $order->note }}</p>
                    @endif
                </div>
            </section>

            <table class="w-full text-left text-sm">
                <thead class="border-y border-line">
                    <tr>
                        <th class="py-2 font-semibold">#</th>
                        <th class="py-2 font-semibold">Item</th>
                        <th class="py-2 pl-3 text-right font-semibold">Rate</th>
                        <th class="py-2 pl-3 text-right font-semibold">Qty</th>
                        <th class="py-2 pl-3 text-right font-semibold">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $index => $item)
                        <tr class="border-b border-line">
                            <td class="py-2 pr-2 font-mono text-muted">{{ $index + 1 }}</td>
                            <td class="py-2 pr-3">{{ $item->product_name }}</td>
                            <td class="py-2 pl-3 text-right whitespace-nowrap font-mono">{{ format_price($item->unit_price) }}</td>
                            <td class="py-2 pl-3 text-right font-mono">{{ $item->qty }}</td>
                            <td class="py-2 pl-3 text-right whitespace-nowrap font-mono">{{ format_price($item->unit_price * $item->qty) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="pt-3 pr-3 text-right text-base">Total</th>
                        <td class="pt-3 text-right whitespace-nowrap font-mono text-lg font-semibold">{{ format_price($order->subtotal) }}</td>
                    </tr>
                </tfoot>
            </table>

            <footer class="mt-10 flex items-end justify-between gap-6 text-sm text-muted">
                <p>Thank you for shopping with us.<br>For help, WhatsApp {{ $site['phones'][1]['label'] ?? $site['phones'][0]['label'] }}.</p>
                <p class="w-40 border-t border-muted pt-1 text-center">Signature</p>
            </footer>
        </article>
    </div>
@endsection
