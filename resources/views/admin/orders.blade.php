@extends('layouts.admin')

@section('title', 'Orders')
@section('heading', 'Orders')

@use('App\Models\Order')

@php
    $filters = array_filter(['status' => $status, 'q' => $q, 'from' => $from, 'to' => $to, 'assigned' => $assigned, 'channel' => $channel]);
    // Assignment filter: only for people who see all orders, once there is a team.
    $showAssigned = $team->isNotEmpty() && ! $teamMember?->onlyAssignedOrders();
    $tabHref = function ($value) use ($filters) {
        $query = http_build_query(array_filter([...$filters, 'status' => $value]));

        return $query ? "/admin/orders?{$query}" : '/admin/orders';
    };
    $tabs = array_merge(
        [['label' => 'All', 'value' => null, 'count' => array_sum($counts)]],
        array_map(fn ($value) => ['label' => $value, 'value' => $value, 'count' => $counts[$value]], Order::STATUSES),
    );
    $filtered = $q !== '' || $from || $to || $assigned || $channel;
@endphp

@section('actions')
    <a href="{{ route('admin.orders.export', $filters) }}" class="btn btn-ghost">Download Excel (CSV)</a>
@endsection

@section('content')
    <form action="/admin/orders" role="search" class="flex flex-col gap-2 lg:flex-row lg:flex-wrap lg:items-end">
        @if ($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <label class="block flex-1 lg:max-w-sm">
            <span class="mb-1 block text-sm font-semibold">Search</span>
            <input name="q" type="search" value="{{ $q }}" placeholder="Order no., phone or name" class="field">
        </label>
        <div class="grid grid-cols-2 gap-2">
            <label class="block">
                <span class="mb-1 block text-sm font-semibold">From</span>
                <input name="from" type="date" value="{{ $from }}" class="field">
            </label>
            <label class="block">
                <span class="mb-1 block text-sm font-semibold">To</span>
                <input name="to" type="date" value="{{ $to }}" class="field">
            </label>
        </div>
        <label class="block">
            <span class="mb-1 block text-sm font-semibold">Type</span>
            <select name="channel" class="field">
                <option value="">All orders</option>
                <option value="dealer" @selected($channel === 'dealer')>Dealer orders</option>
            </select>
        </label>
        @if ($showAssigned)
            <label class="block">
                <span class="mb-1 block text-sm font-semibold">Assigned to</span>
                <select name="assigned" class="field">
                    <option value="">Anyone</option>
                    @if ($teamMember?->exists)
                        <option value="mine" @selected($assigned === 'mine')>Me</option>
                    @endif
                    <option value="none" @selected($assigned === 'none')>Not assigned</option>
                    @foreach ($team as $member)
                        <option value="{{ $member->id }}" @selected($assigned === (string) $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <div class="flex gap-2">
            <button type="submit" class="btn btn-ink shrink-0">Search</button>
            @if ($filtered)
                <a href="{{ $status ? '/admin/orders?status='.$status : '/admin/orders' }}" class="btn btn-ghost shrink-0">Clear</a>
            @endif
        </div>
    </form>

    <nav aria-label="Filter by status" class="mt-4 flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $tab)
            <a href="{{ $tabHref($tab['value']) }}" @if ($tab['value'] === $status) aria-current="page" @endif
                class="min-h-10 shrink-0 rounded-lg border-[1.5px] px-3.5 py-2 text-sm font-semibold capitalize {{ $tab['value'] === $status ? 'border-ink bg-ink text-white' : 'border-line bg-white' }}">
                {{ $tab['label'] }} <span class="font-mono opacity-70">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <p class="mt-6 rounded-xl border border-dashed border-line bg-white p-10 text-center text-muted">
            {{ $filtered ? 'No orders match these filters.' : 'No orders here yet.' }}
        </p>
    @else
        @if ($filtered)
            <p class="mt-5 font-mono text-sm text-muted">{{ $orders->total() }} {{ Str::plural('order', $orders->total()) }} · {{ format_price($orders->getCollection()->sum('subtotal')) }} on this page</p>
        @endif
        <ul class="mt-4 space-y-4">
            @foreach ($orders as $order)
                @php($number = $order->number())
                <li>
                    <article class="rounded-xl border border-line bg-white p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold underline decoration-signal decoration-2 underline-offset-4 hover:decoration-ink">{{ $number }}</a>
                                    <span class="eyebrow rounded px-1.5 py-0.5 !text-[0.65rem] {{ Order::STATUS_STYLES[$order->status] }}">{{ $order->status }}</span>
                                    @if ($order->channel === 'dealer')
                                        <span class="eyebrow rounded bg-ink px-1.5 py-0.5 !text-[0.65rem] text-signal">Dealer</span>
                                    @endif
                                    @if ($order->assignee)
                                        <span class="rounded bg-[#e8efff] px-1.5 py-0.5 text-xs font-semibold text-[#1d4ed8]">→ {{ $order->assignee->name }}</span>
                                    @endif
                                    @if ($order->admin_note)
                                        <span class="rounded bg-paper px-1.5 py-0.5 text-xs font-semibold text-muted" title="{{ $order->admin_note }}">Has note</span>
                                    @endif
                                </p>
                                <p class="mt-1 text-sm text-muted">{{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}</p>
                            </div>
                            <p class="font-mono text-xl font-semibold">{{ format_price($order->subtotal) }}</p>
                        </div>

                        <div class="mt-4 grid gap-5 md:grid-cols-2">
                            <div class="space-y-1">
                                <p class="font-bold">{{ $order->customer_name }}</p>
                                <p class="flex flex-wrap gap-x-4 gap-y-1">
                                    <a href="tel:+91{{ $order->phone }}" class="inline-flex items-center gap-1.5 font-mono hover:underline"><x-icon name="phone" :size="15" /> {{ $order->phone }}</a>
                                    <a href="{{ $order->whatsappTo($order->contactMessage()) }}"
                                        target="_blank" rel="noreferrer" class="inline-flex items-center gap-1.5 font-semibold text-wa hover:underline">
                                        <x-icon name="whatsapp" :size="15" /> WhatsApp
                                    </a>
                                </p>
                                <p class="text-sm">{{ Order::METHOD_LABELS[$order->method] ?? $order->method }}</p>
                                @if ($order->address)
                                    <p class="text-sm text-muted">{{ $order->address }}</p>
                                @endif
                                @if ($order->note)
                                    <p class="text-sm text-muted">Note: {{ $order->note }}</p>
                                @endif
                            </div>
                            <ul class="divide-y divide-line rounded-lg border border-line text-sm">
                                @foreach ($order->items as $item)
                                    <li class="flex justify-between gap-3 px-3 py-2">
                                        <span>{{ $item->qty }} × {{ $item->product_name }}</span>
                                        <span class="shrink-0 font-mono">{{ format_price($item->unit_price * $item->qty) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <label for="status-{{ $order->id }}" class="text-sm font-semibold">Status</label>
                                <select id="status-{{ $order->id }}" name="status" class="field !min-h-10 !w-auto capitalize">
                                    @foreach (Order::STATUSES as $value)
                                        <option value="{{ $value }}" @selected($order->status === $value)>{{ $value }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-ink !min-h-10 !py-1.5">Update</button>
                            </form>
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-ghost !min-h-10 !py-1.5">Open order →</a>
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>

        @include('admin.partials.pager', ['page' => $orders])
    @endif
@endsection
