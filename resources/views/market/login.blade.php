{{-- P5: one login for every role. --}}
@extends('layouts.market-auth')

@section('title', 'Log in')
@section('description', 'Log in to '.config('marketplace.name').' to see your orders and your panel.')

@php
    $old = is_string(old('login')) ? old('login') : '';
    $mode = str_contains($old, '@') ? 'email' : 'phone';
    $roles = [
        ['CUSTOMER', 'green', 'Orders, tracking, payments'],
        ['DEALER', 'amber', 'Store, brand deals, credit'],
        ['BRAND', 'purple', 'Products, dealers, ledger'],
        ['ADMIN', 'navy', 'Whole platform, 2% fee'],
    ];
@endphp

@section('side')
    <h1>Welcome back</h1>
    <p class="intro">One login for everyone. {{ config('marketplace.name') }} opens the right panel for you: Customer, Dealer, Brand or Admin.</p>
    <ul class="lo-rolegrid">
        @foreach ($roles as [$label, $tone, $line])
            <li><span class="lo-badge lo-b-{{ $tone }}">{{ $label }}</span><p>{{ $line }}</p></li>
        @endforeach
    </ul>
    <img src="/market/cctv.jpg" alt="" class="art">
@endsection

@section('form')
    <div x-data="{ mode: @js($mode), show: false, pending: false }">
        <h1>Log in to {{ config('marketplace.name') }}</h1>
        <p class="lo-muted">Use your mobile number or email.</p>

        @if (session('status'))
            <p role="status" class="lo-status">{{ session('status') }}</p>
        @endif

        <div class="lo-row lo-tabs lo-modes">
            @foreach (['phone' => 'Mobile + password', 'email' => 'Email + password'] as $key => $label)
                <button type="button" class="lo-tab {{ $mode === $key ? 'on' : '' }}" :class="{ on: mode === '{{ $key }}' }"
                    @click="if (mode !== '{{ $key }}') { mode = '{{ $key }}'; $refs.login.value = ''; $refs.login.focus() }">{{ $label }}</button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('login') }}" @submit="pending = true">
            @csrf
            <div class="lo-field">
                <label for="login" x-text="mode === 'email' ? 'Email' : 'Mobile number'">{{ $mode === 'email' ? 'Email' : 'Mobile number' }}</label>
                <input id="login" name="login" x-ref="login" required autocomplete="username" value="{{ $old }}"
                    type="{{ $mode === 'email' ? 'email' : 'tel' }}" :type="mode === 'email' ? 'email' : 'tel'"
                    :placeholder="mode === 'email' ? 'you@example.com' : '+91 98XXXXXXXX'"
                    @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
                @error('login') <p id="login-error" role="alert" class="lo-error">{{ $message }}</p> @enderror
            </div>
            <div class="lo-field">
                <label for="password">Password</label>
                <div class="lo-pass">
                    <input id="password" name="password" type="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" placeholder="••••••••">
                    <button type="button" @click="show = ! show" aria-label="Show password" :aria-label="show ? 'Hide password' : 'Show password'">
                        <x-icon name="eye" :size="18" x-show="!show" /><x-icon name="eye-off" :size="18" x-show="show" x-cloak />
                    </button>
                </div>
            </div>
            <div class="lo-row lo-between lo-small lo-remember">
                <label><input type="checkbox" name="remember" value="1" checked> Remember me</label>
                <a href="{{ wa('forgot_password') }}" target="_blank" rel="noreferrer">Forgot password?</a>
            </div>
            <button type="submit" class="lo-btn lo-btn-block lo-btn-lg" :disabled="pending" x-text="pending ? 'Checking…' : 'Log in'">Log in</button>
        </form>

        <div class="lo-or lo-small lo-muted">New to {{ config('marketplace.name') }}?</div>
        <div class="lo-grid lo-joins">
            <a href="{{ route('register.show') }}" class="lo-btn lo-btn-outline lo-btn-sm">Join as customer</a>
            <a href="{{ route('register.show', ['type' => 'dealer']) }}" class="lo-btn lo-btn-outline lo-btn-sm">Become a dealer</a>
            <a href="{{ route('register.show', ['type' => 'brand']) }}" class="lo-btn lo-btn-outline lo-btn-sm">List your brand</a>
        </div>
        <p class="lo-small lo-muted lo-center">Dealer and brand accounts open after KYC approval by {{ config('marketplace.name') }}.<br><a href="{{ route('track') }}">Track an order without login</a></p>
    </div>
@endsection
