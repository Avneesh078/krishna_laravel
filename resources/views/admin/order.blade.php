@extends('layouts.admin')

@use('App\Models\Order')

@php($number = $order->number())

@section('title', "Order {$number}")
@section('eyebrow', 'Order')
@section('heading', $number)
@section('actions')
    <div class="flex flex-wrap gap-2">
        @if ($teamMember?->allows('invoices'))
            @foreach ($invoices as $made)
                <a href="{{ route('admin.invoices.show', $made) }}" class="btn btn-ghost">Invoice {{ $made->number }}{{ $made->status === 'cancelled' ? ' (cancelled)' : '' }}</a>
            @endforeach
            @if ($invoices->where('status', 'issued')->isEmpty())
                <a href="{{ route('admin.invoices.create', ['order' => $order->id]) }}" class="btn btn-signal">Make tax invoice</a>
            @endif
        @endif
        <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn btn-ghost">Print receipt</a>
        <a href="/admin/orders" class="btn btn-ghost">← All orders</a>
    </div>
@endsection

@section('content')
    <div class="grid items-start gap-6 lg:grid-cols-[1.4fr_1fr]">
        <div class="space-y-6">
            {{-- Summary and items --}}
            <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <span class="eyebrow rounded px-1.5 py-0.5 !text-[0.7rem] {{ Order::STATUS_STYLES[$order->status] }}">{{ $order->status }}</span>
                        @if ($order->channel === 'dealer')
                            <span class="eyebrow ml-1 rounded bg-ink px-1.5 py-0.5 !text-[0.7rem] text-signal">Dealer order · dealer prices</span>
                        @endif
                        <p class="mt-2 text-sm text-muted">
                            Placed {{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}
                            @if ($order->updated_at->gt($order->created_at))
                                · updated {{ $order->updated_at->timezone('Asia/Kolkata')->format('j M, g:i a') }}
                            @endif
                        </p>
                    </div>
                    <p class="font-mono text-3xl font-semibold">{{ format_price($order->subtotal) }}</p>
                </div>

                <table class="mt-5 w-full text-left text-sm">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="py-2 font-medium">Item</th>
                            <th class="py-2 text-right font-medium">Price</th>
                            <th class="py-2 text-right font-medium">Qty</th>
                            <th class="py-2 text-right font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr class="border-b border-line">
                                <td class="py-2.5 pr-3">
                                    <a href="/products/{{ $item->product_slug }}" target="_blank" class="font-semibold hover:underline">{{ $item->product_name }}</a>
                                </td>
                                <td class="py-2.5 text-right font-mono">{{ format_price($item->unit_price) }}</td>
                                <td class="py-2.5 text-right font-mono">{{ $item->qty }}</td>
                                <td class="py-2.5 text-right font-mono">{{ format_price($item->unit_price * $item->qty) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="pt-3 text-right">Subtotal</th>
                            <td class="pt-3 text-right font-mono text-lg font-semibold">{{ format_price($order->subtotal) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </section>

            {{-- Status --}}
            <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <h2 class="display text-xl">Status</h2>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3 flex flex-wrap gap-2">
                    @csrf
                    @foreach (Order::STATUSES as $value)
                        <button type="submit" name="status" value="{{ $value }}" @disabled($order->status === $value)
                            class="min-h-10 rounded-lg border-[1.5px] px-3.5 text-sm font-semibold capitalize {{ $order->status === $value ? 'border-ink bg-ink text-white' : 'border-line bg-white hover:border-ink' }}">
                            {{ $value }}
                        </button>
                    @endforeach
                </form>
            </section>

            {{-- Who handles it --}}
            <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <h2 class="display text-xl">Assigned to</h2>
                @if ($teamMember?->allows('team'))
                    <p class="mt-1 text-sm text-muted">Give this order to a team member, for example for delivery or installation. They see it in their Orders.</p>
                    @if ($team->isEmpty())
                        <p class="mt-3 text-sm">No team members can take orders yet. <a href="{{ route('admin.team.create') }}" class="font-semibold underline underline-offset-4">Add a team member</a></p>
                    @else
                        <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="mt-3 flex flex-wrap gap-2">
                            @csrf
                            <label for="assigned_to" class="sr-only">Team member</label>
                            <select id="assigned_to" name="assigned_to" class="field !w-auto min-w-52 flex-1">
                                <option value="">Not assigned</option>
                                @foreach ($team as $member)
                                    <option value="{{ $member->id }}" @selected($order->assigned_to === $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-ink">Save</button>
                        </form>
                    @endif
                @else
                    <p class="mt-2 font-semibold">{{ $order->assignee?->name ?? 'Not assigned' }}</p>
                @endif
            </section>

            {{-- Private note --}}
            <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <h2 class="display text-xl">Shop note</h2>
                <p class="mt-1 text-sm text-muted">Only you see this. For example: paid in cash, delivered by Ramesh, warranty card given.</p>
                <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="mt-3">
                    @csrf
                    <label for="admin_note" class="sr-only">Shop note</label>
                    <textarea id="admin_note" name="admin_note" rows="3" maxlength="1000" class="field">{{ old('admin_note', $order->admin_note) }}</textarea>
                    <button type="submit" class="btn btn-ink mt-2">Save note</button>
                </form>
            </section>
        </div>

        <div class="space-y-6">
            {{-- Customer --}}
            <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <h2 class="display text-xl">Customer</h2>
                <p class="mt-3 text-lg font-bold">{{ $order->customer_name }}</p>
                <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                    <a href="tel:+91{{ $order->phone }}" class="inline-flex items-center gap-1.5 font-mono hover:underline"><x-icon name="phone" :size="15" /> {{ $order->phone }}</a>
                </p>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="font-semibold text-muted">Method</dt>
                        <dd>{{ Order::METHOD_LABELS[$order->method] ?? $order->method }}</dd>
                    </div>
                    @if ($order->address)
                        <div>
                            <dt class="font-semibold text-muted">Address</dt>
                            <dd class="whitespace-pre-line">{{ $order->address }}</dd>
                            <dd><a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($order->address) }}" target="_blank" rel="noreferrer" class="font-semibold underline underline-offset-4">Open in Maps ↗</a></dd>
                        </div>
                    @endif
                    @if ($order->note)
                        <div>
                            <dt class="font-semibold text-muted">Customer's note</dt>
                            <dd>{{ $order->note }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- WhatsApp messages --}}
            <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <h2 class="display text-xl">Message the customer</h2>
                <p class="mt-1 text-sm text-muted">Opens WhatsApp with the message written. You can change it before sending.</p>
                <ul class="mt-3 space-y-2">
                    @foreach ($order->customerMessages() as $label => $message)
                        <li>
                            <a href="{{ $order->whatsappTo($message) }}" target="_blank" rel="noreferrer" title="{{ $message->text() }}"
                                class="flex items-center gap-2 rounded-lg border-[1.5px] border-line px-3 py-2.5 font-semibold hover:border-wa">
                                <x-icon name="whatsapp" :size="18" class="shrink-0 text-wa" /> {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Same customer's other orders --}}
            @if ($history->isNotEmpty())
                <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
                    <h2 class="display text-xl">Earlier orders from this number</h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($history as $past)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <a href="{{ route('admin.orders.show', $past) }}" class="font-mono font-semibold hover:underline">{{ $past->number() }}</a>
                                <span class="text-muted">{{ $past->created_at->timezone('Asia/Kolkata')->format('j M Y') }}</span>
                                <span class="capitalize">{{ $past->status }}</span>
                                <span class="font-mono">{{ format_price($past->subtotal) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection
