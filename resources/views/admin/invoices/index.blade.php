@extends('layouts.admin')

@section('title', 'Invoices')
@section('heading', 'Invoices')
@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.invoices.export', array_filter(['fy' => $fy])) }}" class="btn btn-ghost">Download GST register (CSV)</a>
        <a href="{{ route('admin.invoices.create') }}" class="btn btn-signal">+ New invoice</a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.invoices.index') }}" role="search" class="flex flex-col gap-2 sm:flex-row">
        <label for="invoice-search" class="sr-only">Search invoices</label>
        <input id="invoice-search" name="q" type="search" value="{{ $q }}" placeholder="Invoice no., customer, phone or GSTIN" class="field sm:max-w-sm">
        <label for="invoice-fy" class="sr-only">Financial year</label>
        <select id="invoice-fy" name="fy" class="field sm:max-w-48">
            <option value="">All years</option>
            @foreach ($years as $year)
                <option value="{{ $year }}" @selected($fy === $year)>FY {{ $year }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-ink shrink-0">Search</button>
        @if ($q !== '' || $fy !== '')
            <a href="{{ route('admin.invoices.index') }}" class="btn btn-ghost shrink-0">Clear</a>
        @endif
    </form>

    <ul class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <li class="rounded-xl border border-line bg-white p-4">
            <span class="block font-mono text-2xl font-semibold">{{ $summary['count'] }}</span>
            <span class="block text-sm font-medium text-muted">Invoices{{ $fy ? " in FY {$fy}" : '' }} (not cancelled)</span>
        </li>
        <li class="rounded-xl border border-line bg-white p-4">
            <span class="block font-mono text-2xl font-semibold">{{ format_money($summary['total']) }}</span>
            <span class="block text-sm font-medium text-muted">Total billed</span>
        </li>
        <li class="rounded-xl border bg-white p-4 {{ $summary['due'] > 0 ? 'border-signal-deep' : 'border-line' }}">
            <span class="block font-mono text-2xl font-semibold">{{ format_money($summary['due']) }}</span>
            <span class="block text-sm font-medium text-muted">Still to receive</span>
        </li>
    </ul>

    @if ($invoices->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-line bg-white p-10 text-center">
            <p class="text-muted">{{ $q !== '' || $fy !== '' ? 'No invoices match.' : 'No invoices yet.' }}</p>
            <a href="{{ route('admin.invoices.create') }}" class="btn btn-ink mt-4">Make the first invoice</a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-line bg-white">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 font-medium">Invoice</th>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Customer</th>
                        <th class="px-4 py-3 font-medium">Mode</th>
                        <th class="px-4 py-3 text-right font-medium">Total</th>
                        <th class="px-4 py-3 text-right font-medium">Due</th>
                        <th class="px-4 py-3 text-right font-medium">View</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        @php($cancelled = $invoice->status === 'cancelled')
                        <tr class="border-b border-line last:border-0 {{ $cancelled ? 'text-muted' : '' }}">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.invoices.show', $invoice) }}" class="font-mono font-semibold hover:underline {{ $cancelled ? 'line-through' : '' }}">{{ $invoice->number }}</a>
                                @if ($cancelled)
                                    <span class="eyebrow ml-1 rounded bg-line px-1.5 py-0.5 !text-[0.6rem]">Cancelled</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $invoice->invoice_date->format('j M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold">{{ $invoice->bill_name }}</span>
                                @if ($invoice->bill_gstin)
                                    <span class="block font-mono text-xs text-muted">{{ $invoice->bill_gstin }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $invoice->payment_mode }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ format_money($invoice->total) }}</td>
                            <td class="px-4 py-3 text-right font-mono {{ ! $cancelled && $invoice->balance() > 0 ? 'font-semibold text-rec' : '' }}">
                                {{ $cancelled ? '—' : format_money($invoice->balance()) }}
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.invoices.show', $invoice) }}" class="font-mono font-semibold hover:underline ">show</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pager', ['page' => $invoices])
    @endif
@endsection
