{{-- P4: choose an account type, then sign up. --}}
@extends('layouts.market-auth')

@section('title', 'Create your account')
@section('description', 'Join '.config('marketplace.name').' as a customer, dealer or brand.')

@php
    $roles = [
        'customer' => ['Customer', 'Buy products, track orders and payments', 'user'],
        'dealer' => ['Dealer / Retailer', 'Open a store, buy bulk from brands on credit, sell at your price', 'store'],
        'brand' => ['Brand / Manufacturer', 'List products, give bulk deals to dealers, optional direct store', 'tag'],
    ];
    $points = [
        ['shield', 'Every dealer and brand is KYC verified (GST, PAN, bank)'],
        ['users', 'Customers pay the seller directly'],
        ['tag', 'Flat 2% platform fee for dealers, nothing hidden'],
        ['truck', 'Every order and delivery tracked end to end'],
    ];
    $oldCats = old('categories', []);
    $oldCats = is_array($oldCats) ? $oldCats : [];
    $text = fn (string $key, string $default = '') => is_string(old($key)) ? old($key) : $default;
@endphp

@section('side')
    <h1>Join {{ config('marketplace.name') }}</h1>
    <p class="intro">One account type for each role. Customers, dealers and brands each get their own panel.</p>
    <ul class="lo-points">
        @foreach ($points as [$icon, $line])
            <li><span class="ic"><x-icon :name="$icon" :size="20" /></span> {{ $line }}</li>
        @endforeach
    </ul>
    <img src="/market/join.jpg" alt="" class="art">
@endsection

@section('form')
    <div x-data="{ role: @js($role), show: false, pending: false }">
        <p class="lo-small lo-muted" x-text="role === 'dealer' ? 'Step 1 of 3 · Choose account type' : 'Choose account type'">{{ $role === 'dealer' ? 'Step 1 of 3 · Choose account type' : 'Choose account type' }}</p>
        <h1>Create your account</h1>
        <p class="lo-muted">I am joining as a…</p>

        <div class="lo-roles" role="radiogroup" aria-label="Account type">
            @foreach ($roles as $key => [$label, $hint, $icon])
                <label class="lo-role {{ $role === $key ? 'on' : '' }}" :class="{ on: role === '{{ $key }}' }">
                    <span class="ic {{ $key }}"><x-icon :name="$icon" :size="22" /></span>
                    <span class="lo-grow"><b>{{ $label }}</b><span class="lo-small lo-muted">{{ $hint }}</span></span>
                    <input type="radio" name="account_type" value="{{ $key }}" x-model="role" @checked($role === $key)>
                </label>
            @endforeach
        </div>

        <form method="POST" action="{{ route('register') }}" @submit="pending = true" x-show="role !== 'brand'" @if ($role === 'brand') x-cloak @endif>
            @csrf
            <input type="hidden" name="type" value="{{ $role }}" :value="role">
            <input type="hidden" name="is_dealer" value="{{ $role === 'dealer' ? 1 : 0 }}" :value="role === 'dealer' ? 1 : 0">

            <div class="lo-form">
                <div class="lo-field" x-show="role === 'dealer'" @if ($role !== 'dealer') x-cloak @endif>
                    <label for="business_name">Business name</label>
                    <input id="business_name" name="business_name" maxlength="150" autocomplete="organization" value="{{ $text('business_name') }}" :disabled="role !== 'dealer'" :required="role === 'dealer'">
                    @error('business_name') <p role="alert" class="lo-error">{{ $message }}</p> @enderror
                </div>
                <div class="lo-field">
                    <label for="name" x-text="role === 'dealer' ? 'Owner name' : 'Full name'">{{ $role === 'dealer' ? 'Owner name' : 'Full name' }}</label>
                    <input id="name" name="name" required minlength="2" maxlength="100" autocomplete="name" value="{{ $text('name') }}">
                    @error('name') <p role="alert" class="lo-error">{{ $message }}</p> @enderror
                </div>
                <div class="lo-field">
                    <label for="phone">Mobile number</label>
                    <input id="phone" name="phone" required inputmode="tel" autocomplete="tel" placeholder="+91 98XXXXXXXX" value="{{ $text('phone') }}">
                    @error('phone') <p role="alert" class="lo-error">{{ $message }}</p> @enderror
                </div>
                <div class="lo-field">
                    <label for="email">Email <span class="lo-muted" x-show="role === 'customer'">(optional)</span></label>
                    <input id="email" name="email" type="email" maxlength="150" autocomplete="email" value="{{ $text('email') }}" :required="role === 'dealer'">
                    @error('email') <p role="alert" class="lo-error">{{ $message }}</p> @enderror
                </div>
                <div class="lo-field" x-show="role === 'dealer'" @if ($role !== 'dealer') x-cloak @endif>
                    <label for="gstin">GSTIN <span class="lo-muted">(optional)</span></label>
                    <input id="gstin" name="gstin" maxlength="20" autocapitalize="characters" placeholder="23ABCDE1234F1Z5" value="{{ $text('gstin') }}" :disabled="role !== 'dealer'">
                </div>
                <div class="lo-field" x-show="role === 'dealer'" @if ($role !== 'dealer') x-cloak @endif>
                    <label for="city">City</label>
                    <input id="city" name="city" maxlength="80" autocomplete="address-level2" value="{{ $text('city', config('site.city')) }}" :disabled="role !== 'dealer'">
                </div>
                <div class="lo-field full">
                    <label for="new-password">Password</label>
                    <div class="lo-pass">
                        <input id="new-password" name="password" type="password" :type="show ? 'text' : 'password'" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
                        <button type="button" @click="show = ! show" aria-label="Show password" :aria-label="show ? 'Hide password' : 'Show password'">
                            <x-icon name="eye" :size="18" x-show="!show" /><x-icon name="eye-off" :size="18" x-show="show" x-cloak />
                        </button>
                    </div>
                    @error('password') <p role="alert" class="lo-error">{{ $message }}</p> @enderror
                </div>
                <fieldset class="lo-field full" x-show="role === 'dealer'" :disabled="role !== 'dealer'" @if ($role !== 'dealer') x-cloak @endif>
                    <legend>Categories you sell</legend>
                    <div class="lo-row lo-picks">
                        @foreach (['cctv' => 'CCTV', 'mobile' => 'Mobile', 'computer' => 'Computer'] as $key => $label)
                            <label><input type="checkbox" name="categories[]" value="{{ $key }}" @checked(in_array($key, $oldCats, true))><span class="lo-chip {{ $key }}">{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
            </div>

            <button type="submit" class="lo-btn lo-btn-block lo-btn-lg" :disabled="pending"
                x-text="pending ? 'Please wait…' : (role === 'dealer' ? 'Continue to KYC →' : 'Create account')">{{ $role === 'dealer' ? 'Continue to KYC →' : 'Create account' }}</button>
        </form>

        <div class="lo-card lo-brandsoon" x-show="role === 'brand'" @if ($role !== 'brand') x-cloak @endif>
            <b>Brand accounts are set up by our team</b>
            <p class="lo-small lo-muted">Online sign up for brands is not open yet. Tell us about your brand and products, and we will get in touch.</p>
            <a href="{{ route('contact') }}" class="lo-btn lo-btn-block lo-btn-lg">Contact us to list your brand</a>
        </div>

        <p class="lo-small lo-muted lo-center">Already have an account? <a href="{{ route('login') }}">Log in</a> · Dealer and brand accounts go live after {{ config('marketplace.name') }} approval</p>
    </div>
@endsection
