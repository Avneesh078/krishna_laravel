@extends('layouts.admin-bare')

@section('title', 'Admin sign in')

@section('content')
    <div class="wrap grid min-h-[60vh] place-items-center py-12">
        <div class="w-full max-w-sm rounded-2xl border border-line bg-white p-7">
            <p class="eyebrow text-muted">Shop admin</p>
            <h1 class="display mt-2 mb-6 text-3xl">Sign in</h1>
            @if (session('notice'))
                <p role="status" class="mb-4 rounded-lg bg-signal/25 px-3 py-2 text-sm font-semibold">{{ session('notice') }}</p>
            @endif
            <form method="POST" action="{{ route('admin.login') }}" x-data="{ pending: false }" @submit="pending = true" class="space-y-4">
                @csrf
                <label class="block">
                    <span class="mb-1.5 block font-semibold">Mobile number or email</span>
                    <input name="login" value="{{ old('login') }}" autofocus autocomplete="username" class="field">
                    <span class="mt-1 block text-xs text-muted">Owner: leave this empty to use the shop password.</span>
                </label>
                <label class="block">
                    <span class="mb-1.5 block font-semibold">Password</span>
                    <input name="password" type="password" required autocomplete="current-password"
                        @error('password') aria-invalid="true" aria-describedby="login-error" @enderror class="field">
                </label>
                @error('password')
                    <p id="login-error" role="alert" class="text-sm font-medium text-rec">{{ $message }}</p>
                @enderror
                <button type="submit" :disabled="pending" class="btn btn-ink w-full" x-text="pending ? 'Checking…' : 'Sign in'">Sign in</button>
            </form>
        </div>
    </div>
@endsection
