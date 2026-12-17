{{--
  P11: checkout. Cart lines are grouped by seller. The order is saved by OrderController and
  then sent on WhatsApp; nothing is paid online. Behaviour is in "checkoutForm" (app.js).
--}}
@extends('layouts.market')

@section('title', 'Checkout')
@section('robots', 'noindex')

@php
    $methods = [
        ['id' => 'pickup', 'title' => 'Pick up from shop', 'text' => config('site.address.line1')],
        ['id' => 'delivery', 'title' => 'Delivery', 'text' => 'We confirm availability for your area'],
        ['id' => 'install', 'title' => 'Delivery and installation', 'text' => 'We quote fitting before starting'],
    ];
    $customer = auth('customer')->user();
@endphp

@section('content')
    <div class="lo-container lo-page sm-top"
        x-data="checkoutForm(@js($methods), @js(route('orders.store')), @js(['name' => $customer?->name ?? '', 'phone' => $customer?->phone ?? '']))">
        <h1>Checkout</h1>

        {{-- Sent --}}
        <template x-if="sentUrl">
            <div class="lo-card lo-done">
                <span class="tick"><x-icon name="check" :size="28" /></span>
                <p x-show="orderNo" class="lo-small lo-muted">Order number <b x-text="orderNo"></b></p>
                <h2>Press send in WhatsApp</h2>
                <p class="lo-muted">Your order is written out in WhatsApp. Press send there and we reply with stock, final price and delivery details.</p>
                <a :href="sentUrl" target="_blank" rel="noreferrer" class="lo-btn lo-btn-block lo-btn-lg">Open WhatsApp</a>
                <a href="/" @click="$store.cart.clear()" class="lo-btn lo-btn-outline lo-btn-block">Continue shopping</a>
                <p x-show="orderNo" class="lo-small lo-muted lo-mt">
                    Save your order number. You can check its status any time on
                    <a :href="`/track?order=${orderNo}&phone=${digits}`">Track your order</a>.
                </p>
            </div>
        </template>

        {{-- Empty cart --}}
        <template x-if="!sentUrl && $store.cart.items.length === 0">
            <div class="lo-card lo-empty">
                <p>Your cart is empty.</p>
                <a href="/" class="lo-btn">Start shopping</a>
            </div>
        </template>

        {{-- Form --}}
        <template x-if="!sentUrl && $store.cart.items.length > 0">
            <form @submit.prevent="submit()">
                <p class="lo-note lo-sellnote" x-show="groups.length > 1">
                    Your cart has items from <b x-text="`${groups.length} sellers`"></b>. We confirm each seller’s stock and delivery with you on WhatsApp before you pay.
                </p>

                <div class="lo-checkout">
                    <div>
                        <div class="lo-card">
                            <h2>Your details</h2>
                            <div class="lo-form">
                                <label class="lo-field"><span>Full name</span>
                                    <input required autocomplete="name" minlength="2" pattern=".*\S.*" title="Please enter your name" x-model="name">
                                </label>
                                <label class="lo-field"><span>Mobile number</span>
                                    <input required type="tel" inputmode="tel" autocomplete="tel" x-model="phone" @blur="phoneChecked = true"
                                        :aria-invalid="phoneInvalid" :aria-describedby="phoneInvalid ? 'phone-error' : null">
                                    <small x-show="phoneInvalid" id="phone-error" class="lo-error">Enter a 10-digit mobile number</small>
                                </label>
                            </div>
                            <fieldset class="lo-methods">
                                <legend>How should we get it to you?</legend>
                                <template x-for="item in methods" :key="item.id">
                                    <label :class="{ on: method === item.id }">
                                        <input type="radio" name="method" :value="item.id" x-model="method">
                                        <span><b x-text="item.title"></b><small x-text="item.text"></small></span>
                                    </label>
                                </template>
                            </fieldset>
                            <template x-if="needsAddress">
                                <label class="lo-field"><span>Full address</span>
                                    <textarea required rows="3" autocomplete="street-address" minlength="5" x-model="address"></textarea>
                                </label>
                            </template>
                            <label class="lo-field"><span>Note (optional)</span>
                                <input x-model="note">
                            </label>
                        </div>

                        <template x-for="group in groups" :key="group.seller">
                            <section class="lo-card lo-order">
                                <div class="head">
                                    <b><x-icon name="store" :size="16" /> Sold by <span x-text="group.seller"></span></b>
                                    <b x-text="formatPrice(group.total)"></b>
                                </div>
                                <template x-for="line in group.lines" :key="line.product.slug">
                                    <div class="line">
                                        <img :src="line.product.image" alt="">
                                        <span class="lo-grow"><b x-text="line.product.name"></b><small x-text="`Qty ${line.qty}`"></small></span>
                                        <b x-text="formatPrice(line.total)"></b>
                                    </div>
                                </template>
                            </section>
                        </template>
                    </div>

                    <aside>
                        <div class="lo-card">
                            <h2>Order summary</h2>
                            <dl class="lo-summary">
                                <template x-for="group in groups" :key="group.seller">
                                    <div>
                                        <dt x-text="`${group.seller} (${group.units} ${group.units === 1 ? 'item' : 'items'})`"></dt>
                                        <dd x-text="formatPrice(group.total)"></dd>
                                    </div>
                                </template>
                                <div><dt>Delivery</dt><dd>Confirmed on WhatsApp</dd></div>
                                <div class="total"><dt>Total</dt><dd x-text="formatPrice($store.cart.subtotal)"></dd></div>
                            </dl>
                            <p x-show="error" role="alert" class="lo-error" x-text="error"></p>
                            <button type="submit" :disabled="saving" class="lo-btn lo-btn-block lo-btn-lg lo-mt" x-text="saving ? 'Placing order…' : 'Send order on WhatsApp'"></button>
                            <p class="lo-small lo-muted lo-center">No payment now. We confirm stock, final price and delivery on WhatsApp first.</p>
                        </div>
                        <div class="lo-card lo-mt">
                            <h3>After you order</h3>
                            <p class="lo-small lo-muted">You get an order number to <a href="{{ route('track') }}">track it</a>. You pay only after stock and price are confirmed.</p>
                        </div>
                    </aside>
                </div>
            </form>
        </template>
    </div>
@endsection
