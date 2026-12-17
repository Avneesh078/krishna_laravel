{{-- Make or edit a tax invoice. Totals update as you type (resources/js/app.js → invoiceForm); the server works them out again on save. --}}
@extends('layouts.admin')

@section('title', $invoice ? "Edit {$invoice->number}" : 'New invoice')
@section('eyebrow', 'Invoices')
@section('heading', $invoice ? "Edit {$invoice->number}" : 'New invoice')
@section('actions')
    <a href="{{ $invoice ? route('admin.invoices.show', $invoice) : route('admin.invoices.index') }}" class="btn btn-ghost">Cancel</a>
@endsection

@php
    $section = 'rounded-xl border border-line bg-white p-5';
    $config = [
        'items' => array_values($values['items'] ?? []),
        'inclusive' => (bool) $values['prices_include_tax'],
        'placeOfSupply' => (string) $values['place_of_supply'],
        'shopState' => $shopState,
        'products' => $products,
        'customers' => $customers,
        'received' => (string) ($values['received'] ?? ''),
        'previous' => (string) ($values['previous_balance'] ?? ''),
        'showShip' => (bool) (($values['ship_name'] ?? null) || ($values['ship_address'] ?? null) || ($values['ship_phone'] ?? null) || ($values['ship_gstin'] ?? null)),
    ];
@endphp

@section('content')
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-lg bg-rec/10 px-4 py-3 text-rec">
            <p class="font-semibold">Please fix these and save again:</p>
            <ul class="mt-1 list-disc pl-5 text-sm">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $invoice ? route('admin.invoices.update', $invoice) : route('admin.invoices.store') }}"
        x-data="invoiceForm(@js($config))" @submit="pending = true" class="pb-28">
        @csrf
        @if ($invoice)
            @method('PUT')
        @endif
        @if (! empty($values['order_id']))
            <input type="hidden" name="order_id" value="{{ $values['order_id'] }}">
            <p class="mb-5 rounded-lg bg-ink/5 px-4 py-3 text-sm font-semibold">Filled in from website order {{ order_number((int) $values['order_id']) }}. Check the details, add serial numbers, then save.</p>
        @endif

        <div class="grid items-start gap-5 xl:grid-cols-[1fr_20rem]">
            <div class="min-w-0 space-y-5">
                {{-- Invoice details --}}
                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Invoice</legend>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">Date</span>
                            <input type="date" name="invoice_date" required value="{{ $values['invoice_date'] }}" class="field">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">Payment mode</span>
                            <select name="payment_mode" class="field">
                                @foreach (\App\Models\Invoice::PAYMENT_MODES as $mode)
                                    <option @selected($values['payment_mode'] === $mode)>{{ $mode }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-semibold">Place of supply</span>
                            <select name="place_of_supply" x-model="placeOfSupply" class="field">
                                @foreach ($states as $code => $name)
                                    <option value="{{ $code }}">{{ $code }}-{{ $name }}</option>
                                @endforeach
                            </select>
                            <span class="mt-1 block text-sm text-muted" x-text="sameState ? 'Same state as the shop: CGST + SGST.' : 'Other state: IGST.'"></span>
                        </label>
                    </div>
                    <label class="mt-4 flex cursor-pointer items-start gap-3">
                        <input type="checkbox" name="prices_include_tax" value="1" x-model="inclusive" class="mt-1 h-5 w-5 shrink-0 accent-ink">
                        <span>
                            <span class="block font-semibold">Rates include GST</span>
                            <span class="block text-sm text-muted">Ticked: the rate you type is the price the customer pays (like the store prices). Unticked: GST is added on top.</span>
                        </span>
                    </label>
                </fieldset>

                {{-- Customer --}}
                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Bill to</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">Customer name</span>
                            <input name="bill_name" required maxlength="120" list="customer-options" x-ref="billName" @change="fillCustomer($event.target.value)"
                                value="{{ $values['bill_name'] ?? '' }}" class="field" placeholder="Person or business name">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">Phone <span class="font-normal text-muted">(optional)</span></span>
                            <input name="bill_phone" x-ref="billPhone" type="tel" inputmode="tel" maxlength="15" value="{{ $values['bill_phone'] ?? '' }}" class="field font-mono">
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-semibold">Address <span class="font-normal text-muted">(optional)</span></span>
                            <textarea name="bill_address" x-ref="billAddress" rows="2" maxlength="300" class="field">{{ $values['bill_address'] ?? '' }}</textarea>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">GSTIN <span class="font-normal text-muted">(for business customers)</span></span>
                            <input name="bill_gstin" x-ref="billGstin" maxlength="15" autocapitalize="characters" @input="gstinState($event.target.value)"
                                value="{{ $values['bill_gstin'] ?? '' }}" class="field font-mono uppercase" placeholder="23ABCDE1234F1Z5">
                        </label>
                    </div>

                    <label class="mt-4 flex cursor-pointer items-center gap-3">
                        <input type="checkbox" x-model="showShip" class="h-5 w-5 accent-ink">
                        <span class="font-semibold">Ship to a different address</span>
                    </label>
                    <template x-if="showShip">
                        <div class="mt-4 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block font-semibold">Ship-to name</span>
                                <input name="ship_name" maxlength="120" value="{{ $values['ship_name'] ?? '' }}" class="field">
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block font-semibold">Phone</span>
                                <input name="ship_phone" type="tel" maxlength="15" value="{{ $values['ship_phone'] ?? '' }}" class="field font-mono">
                            </label>
                            <label class="block sm:col-span-2">
                                <span class="mb-1.5 block font-semibold">Address</span>
                                <textarea name="ship_address" rows="2" maxlength="300" class="field">{{ $values['ship_address'] ?? '' }}</textarea>
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block font-semibold">GSTIN</span>
                                <input name="ship_gstin" maxlength="15" value="{{ $values['ship_gstin'] ?? '' }}" class="field font-mono uppercase">
                            </label>
                        </div>
                    </template>
                </fieldset>

                {{-- Items --}}
                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Items</legend>
                    <p class="-mt-1 mb-3 text-sm text-muted">Pick a product from the list to fill its rate, HSN and GST, or type anything (services, installation charges).</p>

                    <ol class="space-y-3">
                        <template x-for="(item, index) in items" :key="item.key">
                            <li class="rounded-lg border border-line p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-sm font-semibold text-muted" x-text="`Item ${index + 1}`"></span>
                                    <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="inline-flex items-center gap-1 text-sm font-semibold text-rec hover:underline">
                                        <x-icon name="trash" :size="15" /> Remove
                                    </button>
                                </div>
                                <div class="mt-2 grid gap-3 sm:grid-cols-6">
                                    <label class="block sm:col-span-4">
                                        <span class="mb-1 block text-sm font-semibold">Item / model</span>
                                        <input :name="`items[${index}][description]`" x-model="item.description" @change="fillProduct(item)" list="product-options" required maxlength="200" class="field">
                                    </label>
                                    <label class="block sm:col-span-2">
                                        <span class="mb-1 block text-sm font-semibold">HSN</span>
                                        <input :name="`items[${index}][hsn]`" x-model="item.hsn" inputmode="numeric" maxlength="8" class="field font-mono">
                                    </label>
                                    <label class="block sm:col-span-6">
                                        <span class="mb-1 block text-sm font-semibold">Serial no. <span class="font-normal text-muted">(optional, comma between several)</span></span>
                                        <input :name="`items[${index}][serial_no]`" x-model="item.serial_no" maxlength="200" class="field font-mono">
                                    </label>
                                    <label class="block">
                                        <span class="mb-1 block text-sm font-semibold">Qty</span>
                                        <input :name="`items[${index}][qty]`" x-model="item.qty" inputmode="decimal" required class="field font-mono">
                                    </label>
                                    <label class="block">
                                        <span class="mb-1 block text-sm font-semibold">Unit</span>
                                        <input :name="`items[${index}][unit]`" x-model="item.unit" list="unit-options" maxlength="10" class="field">
                                    </label>
                                    <label class="block sm:col-span-2">
                                        <span class="mb-1 block text-sm font-semibold">Rate ₹ <span class="font-normal text-muted" x-text="inclusive ? '(with GST)' : '(before GST)'"></span></span>
                                        <input :name="`items[${index}][price]`" x-model="item.price" inputmode="decimal" required class="field font-mono">
                                    </label>
                                    <label class="block">
                                        <span class="mb-1 block text-sm font-semibold">GST %</span>
                                        <select :name="`items[${index}][gst_rate]`" x-model="item.gst_rate" class="field">
                                            @foreach ($rates as $rate)
                                                <option value="{{ $rate }}">{{ $rate }}%</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <div class="text-right">
                                        <span class="mb-1 block text-sm font-semibold">Amount</span>
                                        <span class="block py-2.5 font-mono font-semibold" x-text="money(line(item).gross)"></span>
                                    </div>
                                </div>
                            </li>
                        </template>
                    </ol>
                    <button type="button" @click="addItem()" class="btn btn-ghost mt-3"><x-icon name="plus" :size="18" /> Add item</button>
                </fieldset>

                {{-- Payment --}}
                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Payment</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">Received now ₹</span>
                            <div class="flex gap-2">
                                <input name="received" x-model="received" inputmode="decimal" class="field font-mono" placeholder="0">
                                <button type="button" @click="received = String(totals.total / 100)" class="btn btn-ghost shrink-0 !px-3 text-sm">Paid in full</button>
                            </div>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block font-semibold">Previous balance ₹ <span class="font-normal text-muted">(optional)</span></span>
                            <input name="previous_balance" x-model="previous" inputmode="decimal" class="field font-mono" placeholder="0">
                            <span class="mt-1 block text-sm text-muted">Money this customer already owed. Printed with the current balance.</span>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-semibold">Note on invoice <span class="font-normal text-muted">(optional)</span></span>
                            <input name="notes" maxlength="500" value="{{ $values['notes'] ?? '' }}" class="field" placeholder="For example: 1 year warranty on cameras">
                        </label>
                    </div>
                </fieldset>
            </div>

            {{-- Live totals --}}
            <aside class="rounded-xl border border-line bg-white p-5 xl:sticky xl:top-6">
                <h2 class="display text-xl">Totals</h2>
                <dl class="mt-3 space-y-1.5 text-[0.95rem]">
                    <div class="flex justify-between gap-3"><dt>Sub total (before GST)</dt><dd class="font-mono" x-text="money(totals.taxable)"></dd></div>
                    <template x-for="group in totals.rates" :key="group.rate">
                        <div x-show="group.rate > 0" class="space-y-1.5">
                            <template x-if="sameState">
                                <div class="space-y-1.5">
                                    <div class="flex justify-between gap-3"><dt x-text="`CGST @ ${group.rate / 2}%`"></dt><dd class="font-mono" x-text="money(group.cgst)"></dd></div>
                                    <div class="flex justify-between gap-3"><dt x-text="`SGST @ ${group.rate / 2}%`"></dt><dd class="font-mono" x-text="money(group.sgst)"></dd></div>
                                </div>
                            </template>
                            <template x-if="!sameState">
                                <div class="flex justify-between gap-3"><dt x-text="`IGST @ ${group.rate}%`"></dt><dd class="font-mono" x-text="money(group.igst)"></dd></div>
                            </template>
                        </div>
                    </template>
                    <div class="flex justify-between gap-3 text-muted"><dt>Round off</dt><dd class="font-mono" x-text="money(totals.roundOff)"></dd></div>
                    <div class="flex items-baseline justify-between gap-3 border-t-2 border-ink pt-2"><dt class="font-bold">Grand total</dt><dd class="font-mono text-2xl font-semibold" x-text="money(totals.total)"></dd></div>
                    <div class="flex justify-between gap-3"><dt>Balance due</dt><dd class="font-mono font-semibold" :class="balance > 0 ? 'text-rec' : 'text-wa'" x-text="money(balance)"></dd></div>
                </dl>
                <p class="mt-3 text-sm text-muted" x-text="words"></p>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 backdrop-blur lg:left-60">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <button type="submit" :disabled="pending" class="btn btn-signal" x-text="pending ? 'Saving…' : @js($invoice ? 'Save changes' : 'Save invoice')">{{ $invoice ? 'Save changes' : 'Save invoice' }}</button>
                <span class="font-mono text-lg font-semibold" x-text="money(totals.total)"></span>
                @unless ($invoice)
                    <span class="text-sm text-muted">The invoice number is given when you save.</span>
                @endunless
            </div>
        </div>

        {{-- Suggestion lists for the inputs above. Kept outside the fieldsets: inside them, Chrome collapses the next grid to zero width. --}}
        <datalist id="customer-options">
            <template x-for="customer in customers" :key="customer.bill_name"><option :value="customer.bill_name"></option></template>
        </datalist>
        <datalist id="product-options">
            <template x-for="product in products" :key="product.name"><option :value="product.name"></option></template>
        </datalist>
        <datalist id="unit-options"><option value="Nos"><option value="Mtr"><option value="Box"><option value="Set"><option value="Pair"><option value="Job"></datalist>
    </form>
@endsection
