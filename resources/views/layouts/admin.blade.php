{{--
  Admin pages: sidebar (top bar on phones) around @section('content').
  Sections: title, heading, eyebrow, actions (buttons beside the heading).
--}}
@extends('layouts.base', ['titleSuffix' => 'LookOn Admin'])

@section('robots', 'noindex, nofollow')

@php
    $links = [
        ['href' => '/admin', 'label' => 'Dashboard', 'section' => 'dashboard', 'active' => request()->is('admin')],
        ['href' => '/admin/orders', 'label' => 'Orders', 'section' => 'orders', 'active' => request()->is('admin/orders', 'admin/orders/*')],
        ['href' => '/admin/invoices', 'label' => 'Invoices', 'section' => 'invoices', 'active' => request()->is('admin/invoices', 'admin/invoices/*')],
        ['href' => '/admin/products', 'label' => 'Products', 'section' => 'products', 'active' => request()->is('admin/products', 'admin/products/*') && ! request()->is('admin/products/new')],
        ['href' => '/admin/products/new', 'label' => 'Add product', 'section' => 'products', 'active' => request()->is('admin/products/new')],
        ['href' => '/admin/categories', 'label' => 'Categories', 'section' => 'categories', 'active' => request()->is('admin/categories')],
        ['href' => '/admin/dealers', 'label' => 'Dealers', 'section' => 'dealers', 'active' => request()->is('admin/dealers', 'admin/dealers/*')],
        ['href' => '/admin/team', 'label' => 'Team & access', 'section' => 'team', 'active' => request()->is('admin/team', 'admin/team/*')],
    ];
    // Only the sections the signed-in person may open (see App\Models\TeamMember).
    $teamMember ??= null;
    $links = array_filter($links, fn ($link) => ! $teamMember || $teamMember->allows($link['section']));
@endphp

@section('body')
    <div class="flex min-h-screen flex-col bg-paper lg:flex-row">
        <aside class="on-ink bg-ink text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-60 lg:shrink-0 lg:flex-col">
            <div class="flex items-center justify-between gap-3 px-4 py-3 lg:px-5 lg:py-6">
                <x-logo tone="light" href="/admin" />
                <form method="POST" action="{{ route('admin.logout') }}" class="lg:hidden">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-white/80 hover:bg-white/10">Sign out</button>
                </form>
            </div>
            <div class="px-3 pb-3 lg:flex-1 lg:pb-0">
                <nav aria-label="Admin" class="flex gap-1 overflow-x-auto lg:flex-col">
                    @foreach ($links as $link)
                        <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                            class="shrink-0 rounded-lg px-3 py-2.5 text-[0.95rem] font-semibold transition-colors {{ $link['active'] ? 'bg-signal text-ink' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
            </div>
            <div class="hidden space-y-1 border-t border-white/10 p-3 lg:block">
                @if ($teamMember)
                    <p class="px-3 pb-2 text-sm text-white/60">Signed in as <span class="block font-semibold text-white">{{ $teamMember->name }}</span></p>
                @endif
                <a href="/" target="_blank" rel="noreferrer" class="block rounded-lg px-3 py-2.5 text-[0.95rem] font-semibold text-white/80 hover:bg-white/10 hover:text-white">View store ↗</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left text-[0.95rem] font-semibold text-white/80 hover:bg-white/10 hover:text-white">Sign out</button>
                </form>
            </div>
        </aside>

        <main class="min-w-0 flex-1">
            <div class="mx-auto max-w-6xl px-4 py-7 sm:px-6 lg:px-8 lg:py-10">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-muted">@yield('eyebrow', 'Shop admin')</p>
                        <h1 class="display mt-1 text-3xl sm:text-4xl">@yield('heading')</h1>
                    </div>
                    @yield('actions')
                </div>
                @if (session('notice'))
                    <p role="status" class="mb-5 rounded-lg bg-ink/5 px-4 py-3 font-semibold">{{ session('notice') }}</p>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
@endsection
