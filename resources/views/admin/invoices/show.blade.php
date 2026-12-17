{{--
  The printable tax invoice (A4). Press Print, or "Save as PDF" in the print dialog.
  Layout follows the shop's invoice design; business details come from config/site.php → business.
--}}
@extends('layouts.admin-bare')

@section('title', "Invoice {$invoice->number}")

@php
    $cancelled = $invoice->status === 'cancelled';
    $items = $invoice->items;
    $blankRows = max(0, 8 - $items->count());
    $rates = $invoice->taxByRate();
    $same = $invoice->sameState();
    $rate = fn ($value) => \App\Services\InvoiceMath::rateKey($value);
    $hasShip = $invoice->ship_name || $invoice->ship_address || $invoice->ship_phone || $invoice->ship_gstin;
    $phoneDigits = preg_replace('/\D/', '', (string) $invoice->bill_phone);
    $waPhone = strlen($phoneDigits) === 10 ? '91'.$phoneDigits : $phoneDigits;
    $box = 'rounded-[10px] border border-[#d5dbe8]';
    $label = 'text-[11px] font-bold uppercase tracking-[0.08em] text-[#1f3a8a]';
@endphp

@push('head')
    <style>
        @page { size: A4; margin: 8mm; }
        @media print {
            html, body { background: #fff !important; }
            .invoice-sheet { box-shadow: none !important; width: auto !important; min-height: 0 !important; padding: 0 !important; zoom: .9; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { break-inside: avoid; }
        }
        /* On a phone the A4 sheet shrinks to fit the screen (--fit is set below); printing stays true A4. */
        @media screen { .invoice-sheet { zoom: var(--fit, 1); } }
    </style>
@endpush

@section('content')
    {{-- Toolbar (not printed) --}}
    <div class="sticky top-0 z-10 border-b border-line bg-white/95 backdrop-blur print:hidden">
        <div class="mx-auto flex max-w-[210mm] flex-wrap items-center gap-2 px-4 py-3">
            <a href="{{ route('admin.invoices.index') }}" class="btn btn-ghost !min-h-9 !px-3 !py-1 text-sm">← Invoices</a>
            <button type="button" onclick="window.print()" class="btn btn-ink !min-h-9 !px-3 !py-1 text-sm">Print / Save PDF</button>
            @if ($copy === 'Original for Recipient')
                <a href="?copy=duplicate" class="btn btn-ghost !min-h-9 !px-3 !py-1 text-sm">Shop copy</a>
            @else
                <a href="?" class="btn btn-ghost !min-h-9 !px-3 !py-1 text-sm">Customer copy</a>
            @endif
            @if ($waPhone && ! $cancelled)
                <a href="{{ $invoice->shareMessage()->url($waPhone) }}" target="_blank" rel="noreferrer" class="btn btn-wa !min-h-9 !px-3 !py-1 text-sm">
                    <x-icon name="whatsapp" :size="16" /> WhatsApp
                </a>
            @endif
            <span class="flex-1"></span>
            @unless ($cancelled)
                <a href="{{ route('admin.invoices.edit', $invoice) }}" class="btn btn-ghost !min-h-9 !px-3 !py-1 text-sm">Edit</a>
                <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}"
                    onsubmit="return confirm(@js("Cancel invoice {$invoice->number}? It keeps its number but counts as zero. This cannot be undone."))">
                    @csrf
                    <button type="submit" class="btn btn-ghost !min-h-9 !px-3 !py-1 text-sm text-rec">Cancel invoice</button>
                </form>
            @endunless
        </div>
        @if (session('notice'))
            <p role="status" class="mx-auto max-w-[210mm] px-4 pb-3 font-semibold text-wa">{{ session('notice') }}</p>
        @endif
        @if ($invoice->order_id)
            <p class="mx-auto max-w-[210mm] px-4 pb-3 text-sm text-muted">Made from website order
                <a href="{{ route('admin.orders.show', $invoice->order_id) }}" class="font-semibold underline">{{ order_number($invoice->order_id) }}</a>.</p>
        @endif
    </div>

    <div class="overflow-x-auto py-6 print:overflow-visible print:py-0">
        <article class="invoice-sheet relative mx-auto flex min-h-[297mm] w-[210mm] flex-col bg-white px-[12mm] pb-[10mm] pt-0 text-[13px] leading-snug text-[#1b2333] shadow-xl shadow-ink/10">
            <div class="-mx-[12mm] mb-5 h-2 bg-[#1f3a8a] print:mx-0"></div>

            @if ($cancelled)
                <div class="pointer-events-none absolute inset-0 grid place-items-center overflow-hidden" aria-hidden="true">
                    <span class="-rotate-30 rounded-xl border-[6px] border-rec/40 px-8 py-2 text-[64px] font-black tracking-widest text-rec/30">CANCELLED</span>
                </div>
            @endif

            {{-- Header --}}
            <header class="flex items-start justify-between gap-6 border-b-2 border-[#1f3a8a] pb-4">
                <div class="flex items-start gap-4">
                    <span class="grid h-[72px] w-[72px] shrink-0 place-items-center rounded-2xl bg-[#1f3a8a] text-signal"><x-k-mark class="w-10" /></span>
                    <div>
                        <p class="text-[30px] font-extrabold leading-none tracking-tight text-[#1f3a8a] [font-stretch:110%]">{{ $business['legal_name'] }}</p>
                        <p class="mt-1.5 text-[14px] font-semibold">{{ $business['trade_line'] }}</p>
                        <p class="mt-1 max-w-[105mm] text-[12px] text-[#4a5568]">{{ $business['address'] }}</p>
                        <p class="text-[12px] text-[#4a5568]">Ph: {{ $business['phone'] }} · Email: {{ $business['email'] }}</p>
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <p class="text-[26px] font-extrabold tracking-wide">TAX INVOICE</p>
                    <p class="mt-1 text-[12px] text-[#4a5568]">{{ $copy }}</p>
                    <p class="mt-2 text-[13px] font-bold">GSTIN: {{ $business['gstin'] }}</p>
                    <p class="text-[12px] text-[#4a5568]">State: {{ $business['state'] }}, Code: {{ $business['state_code'] }}</p>
                </div>
            </header>

            {{-- Invoice facts --}}
            <dl class="mt-4 grid grid-cols-4 divide-x divide-[#d5dbe8] {{ $box }}">
                @foreach ([
                    ['Invoice No.', $invoice->number],
                    ['Invoice Date', $invoice->invoice_date->format('d/m/Y')],
                    ['Place of Supply', $invoice->placeOfSupplyLabel()],
                    ['Payment Mode', $invoice->payment_mode],
                ] as [$term, $value])
                    <div class="px-3.5 py-2">
                        <dt class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#4a5568]">{{ $term }}</dt>
                        <dd class="mt-0.5 font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Parties --}}
            <div class="mt-3 grid grid-cols-2 gap-3">
                @foreach ([
                    ['Bill To', '', $invoice->bill_name, $invoice->bill_address, $invoice->bill_phone, $invoice->bill_gstin],
                    ['Ship To', '(if different)', $invoice->ship_name, $invoice->ship_address, $invoice->ship_phone, $invoice->ship_gstin],
                ] as [$title, $hint, $name, $address, $phone, $gstin])
                    <section class="{{ $box }} px-3.5 py-2.5">
                        <h2 class="{{ $label }}">{{ $title }} <span class="font-normal normal-case tracking-normal text-[#4a5568]">{{ $hint }}</span></h2>
                        @if ($title === 'Ship To' && ! $hasShip)
                            <p class="mt-2 text-[#4a5568]">Same as Bill To</p>
                        @else
                            <table class="mt-1.5 w-full">
                                <tbody>
                                    @foreach (['Name' => $name, 'Address' => $address, 'Phone' => $phone, 'GSTIN' => $gstin] as $field => $value)
                                        <tr>
                                            <th class="w-[72px] py-px pr-2 text-left align-top font-normal text-[#4a5568]">{{ $field }}</th>
                                            <td class="py-px align-top {{ $field === 'Name' ? 'font-bold' : '' }} {{ $field === 'GSTIN' ? 'font-mono text-[12px]' : '' }}">{{ $value ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>
                @endforeach
            </div>

            {{-- Items --}}
            <div class="mt-3 overflow-hidden rounded-[10px] border border-[#1f3a8a]">
                <table class="w-full border-collapse text-[12.5px]">
                    <thead class="bg-[#1f3a8a] text-left text-[11.5px] font-bold uppercase tracking-[0.04em] text-white">
                        <tr>
                            <th class="w-8 px-2 py-2 text-center">#</th>
                            <th class="px-2.5 py-2">Item · Model · Serial No.</th>
                            <th class="w-[17mm] border-l border-white/25 px-2 py-2 text-center">HSN</th>
                            <th class="w-[14mm] border-l border-white/25 px-2 py-2 text-right">Qty</th>
                            <th class="w-[24mm] border-l border-white/25 px-2 py-2 text-right">Rate ₹</th>
                            <th class="w-[14mm] border-l border-white/25 px-2 py-2 text-right">GST%</th>
                            <th class="w-[27mm] border-l border-white/25 px-2 py-2 text-right">Amount ₹</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $index => $item)
                            <tr class="border-b border-[#e3e7ef] align-top">
                                <td class="px-2 py-1 text-center text-[#4a5568]">{{ $index + 1 }}</td>
                                <td class="px-2.5 py-1">
                                    <span class="font-semibold">{{ $item->description }}</span>
                                    @if ($item->serial_no)
                                        <span class="block text-[11.5px] text-[#4a5568]">S/N: {{ $item->serial_no }}</span>
                                    @endif
                                </td>
                                <td class="border-l border-[#e3e7ef] px-2 py-1 text-center font-mono text-[12px]">{{ $item->hsn }}</td>
                                <td class="border-l border-[#e3e7ef] px-2 py-1 text-right">{{ $item->qtyLabel() }} <span class="text-[11px] text-[#4a5568]">{{ $item->unit }}</span></td>
                                <td class="border-l border-[#e3e7ef] px-2 py-1 text-right font-mono text-[12px]">{{ format_money($item->unitRate(), false) }}</td>
                                <td class="border-l border-[#e3e7ef] px-2 py-1 text-right">{{ $rate($item->gst_rate) }}%</td>
                                <td class="border-l border-[#e3e7ef] px-2 py-1 text-right font-mono text-[12px]">{{ format_money($item->taxable, false) }}</td>
                            </tr>
                        @endforeach
                        @for ($i = 0; $i < $blankRows; $i++)
                            <tr class="h-[26px] border-b border-[#e3e7ef] last:border-0">
                                <td class="px-2 text-center text-[#a0a8b8]">{{ $items->count() + $i + 1 }}</td>
                                <td></td>
                                @for ($c = 0; $c < 5; $c++)
                                    <td class="border-l border-[#e3e7ef]"></td>
                                @endfor
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            @if ($invoice->prices_include_tax)
                <p class="mt-1 text-right text-[11px] text-[#4a5568]">Rate and Amount are before GST; GST is added below.</p>
            @endif

            {{-- Words, bank and totals --}}
            <div class="mt-3 grid grid-cols-[1fr_76mm] gap-3">
                <div class="space-y-3">
                    <section class="{{ $box }} px-3.5 py-2.5">
                        <h2 class="{{ $label }}">Amount in Words</h2>
                        <p class="mt-1.5 font-semibold">{{ amount_in_words($invoice->total) }}</p>
                    </section>

                    <section class="flex gap-3 {{ $box }} px-3.5 py-2.5">
                        <div class="min-w-0 flex-1">
                            <h2 class="{{ $label }}">Bank / Payment Details</h2>
                            <dl class="mt-1.5 space-y-0.5">
                                @foreach ([
                                    'Bank' => $business['bank']['name'],
                                    'A/c Name' => $business['bank']['holder'],
                                    'A/c No.' => $business['bank']['account'],
                                    'IFSC' => $business['bank']['ifsc'],
                                    'UPI ID' => $business['upi_id'],
                                ] as $term => $value)
                                    @if ($value)
                                        <div class="flex gap-1.5"><dt class="text-[#4a5568]">{{ $term }}:</dt><dd class="font-semibold">{{ $value }}</dd></div>
                                    @endif
                                @endforeach
                            </dl>
                        </div>
                        @if ($qr)
                            <figure class="w-[28mm] shrink-0 text-center">
                                <img src="{{ $qr }}" alt="UPI QR code to pay {{ format_money($invoice->balance()) }}" class="h-[28mm] w-[28mm]">
                                <figcaption class="mt-1 text-[10.5px] text-[#4a5568]">Scan to pay {{ format_money($invoice->balance()) }}</figcaption>
                            </figure>
                        @endif
                    </section>
                </div>

                <section class="flex flex-col overflow-hidden rounded-[10px] border border-[#d5dbe8]">
                    <table class="w-full">
                        <tbody class="[&_td]:px-3.5 [&_td]:py-1 [&_tr]:border-b [&_tr]:border-[#e3e7ef]">
                            <tr><td>Sub Total</td><td class="text-right font-mono">{{ format_money($invoice->taxable) }}</td></tr>
                            @foreach ($rates as $group)
                                @continue($group['rate'] == 0)
                                @if ($same)
                                    <tr><td>CGST @ {{ $rate($group['rate'] / 2) }}%</td><td class="text-right font-mono">{{ format_money($group['cgst']) }}</td></tr>
                                    <tr><td>SGST @ {{ $rate($group['rate'] / 2) }}%</td><td class="text-right font-mono">{{ format_money($group['sgst']) }}</td></tr>
                                @else
                                    <tr><td>IGST @ {{ $rate($group['rate']) }}%</td><td class="text-right font-mono">{{ format_money($group['igst']) }}</td></tr>
                                @endif
                            @endforeach
                            <tr><td>Round Off</td><td class="text-right font-mono">{{ format_money($invoice->round_off) }}</td></tr>
                        </tbody>
                    </table>
                    <div class="mt-auto flex items-center justify-between bg-[#1f3a8a] px-3.5 py-3 text-white">
                        <span class="text-[16px] font-extrabold tracking-wide">GRAND TOTAL</span>
                        <span class="font-mono text-[17px] font-bold">{{ format_money($invoice->total) }}</span>
                    </div>
                    @if ($invoice->received > 0 || $invoice->payment_mode === 'Credit' || $invoice->previous_balance > 0)
                        <table class="w-full text-[12.5px]">
                            <tbody class="[&_td]:px-3.5 [&_td]:py-1 [&_tr]:border-t [&_tr]:border-[#e3e7ef]">
                                <tr><td>Received</td><td class="text-right font-mono">{{ format_money($invoice->received) }}</td></tr>
                                <tr><td>Balance</td><td class="text-right font-mono">{{ format_money($invoice->balance()) }}</td></tr>
                                @if ($invoice->previous_balance > 0)
                                    <tr><td>Previous Balance</td><td class="text-right font-mono">{{ format_money($invoice->previous_balance) }}</td></tr>
                                    <tr class="font-bold"><td>Current Balance</td><td class="text-right font-mono">{{ format_money($invoice->currentBalance()) }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    @endif
                </section>
            </div>

            {{-- Terms and signature --}}
            <div class="mt-auto grid grid-cols-[1fr_55mm] items-end gap-6 pt-4">
                <section>
                    @if ($invoice->notes)
                        <p class="mb-3"><span class="font-semibold">Note:</span> {{ $invoice->notes }}</p>
                    @endif
                    <h2 class="{{ $label }} !text-[12px]">Terms &amp; Conditions</h2>
                    <ol class="mt-1 list-decimal space-y-0.5 pl-4 text-[12px] text-[#2d3748]">
                        @foreach ($business['terms'] as $term)
                            <li>{{ $term }}</li>
                        @endforeach
                    </ol>
                </section>
                <div class="text-right">
                    <p class="font-bold">For {{ $business['legal_name'] }}</p>
                    <p class="mt-11 border-t border-[#1b2333] pt-1 text-[12px] text-[#4a5568]">Authorised Signatory</p>
                </div>
            </div>
            <p class="mt-2 text-center text-[10.5px] text-[#a0a8b8]">This is a computer-generated invoice.</p>
        </article>
    </div>
    <script>
        // Scale the A4 sheet (210 mm ≈ 794 px) down to the screen width on phones.
        (() => {
            const sheet = document.querySelector('.invoice-sheet');
            const fit = () => sheet.style.setProperty('--fit', Math.min(1, (document.documentElement.clientWidth - 16) / 794).toFixed(3));
            fit();
            addEventListener('resize', fit);
        })();
    </script>
@endsection
