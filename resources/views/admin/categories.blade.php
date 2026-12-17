@extends('layouts.admin')

@section('title', 'Categories')
@section('heading', 'Categories')

@php($menuCategory = config('site.menu_category'))

@section('content')
    <section class="rounded-xl border border-line bg-white p-5">
        <h2 class="display text-xl">Add a category</h2>
        <p class="mb-4 mt-1 text-sm text-muted">
            It shows in the store (home page, shop filters and footer) once it has a product. Choose it on a product's page under Category.
        </p>
        @include('admin.partials.category-form', ['category' => null])
    </section>

    <section class="mt-6">
        <h2 class="display mb-3 text-xl">{{ $categories->count() }} {{ $categories->count() === 1 ? 'category' : 'categories' }}</h2>
        <ul class="space-y-3">
            @foreach ($categories as $category)
                @php($locked = $category->slug === $menuCategory)
                <li>
                    {{-- Stays open after a failed save, so the error is next to the form. --}}
                    <details class="group rounded-xl border border-line bg-white open:border-ink" @if (session('form') === "cat-{$category->id}") open @endif>
                        <summary class="flex cursor-pointer list-none items-center gap-4 p-3.5 [&::-webkit-details-marker]:hidden">
                            <span class="relative block h-14 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-white">
                                <img src="{{ $category->photo }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-contain p-1">
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold leading-snug">{{ $category->label }}</span>
                                <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-mono text-xs text-muted">{{ $category->slug }} · position {{ $category->sort_order }}</span>
                                    <span class="rounded px-1.5 py-0.5 text-xs font-bold {{ $category->product_count > 0 ? 'bg-paper' : 'bg-signal/40' }}">
                                        {{ $category->product_count === 0 ? 'Empty, not in store' : $category->product_count.' '.($category->product_count === 1 ? 'product' : 'products') }}
                                    </span>
                                </span>
                            </span>
                            <span class="btn btn-ghost !min-h-9 shrink-0 !px-3 !py-1 text-sm">
                                <span class="group-open:hidden">Edit</span>
                                <span class="hidden group-open:inline">Close</span>
                            </span>
                        </summary>
                        <div class="space-y-4 border-t border-line p-5">
                            @include('admin.partials.category-form', ['category' => $category, 'fixedSlug' => $locked])
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                                @if ($category->product_count > 0)
                                    <a href="/admin/products?category={{ urlencode($category->slug) }}" class="font-semibold underline-offset-4 hover:underline">See its products →</a>
                                @else
                                    <span></span>
                                @endif
                                @if ($locked || $category->product_count > 0)
                                    <p class="text-sm text-muted">
                                        {{ $locked ? 'Used by the main menu, so it cannot be deleted.' : 'To delete it, first move its '.$category->product_count.' '.($category->product_count === 1 ? 'product' : 'products').' to another category.' }}
                                    </p>
                                @else
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm(@js('Delete the category "'.$category->label.'"?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost text-rec">Delete category</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </details>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
