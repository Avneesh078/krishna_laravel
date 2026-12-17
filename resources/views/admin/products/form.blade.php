{{-- Add product (no $product) or edit product. After a failed save, old() refills what was typed. --}}
@extends('layouts.admin')

@section('title', $product ? 'Edit product' : 'Add product')
@section('eyebrow', 'Products')
@section('heading', $product ? 'Edit product' : 'Add product')

@php
    // After a failed save the checkboxes come back from old input; on first load from the product.
    $hasOld = session()->hasOldInput();
    $checked = fn ($key, $default) => $hasOld ? (bool) old($key) : $default;
    $section = 'space-y-4 rounded-xl border border-line bg-white p-5';
@endphp

@section('content')
    @if ($product)
        @if (session('created'))
            <p role="status" class="mb-5 rounded-lg bg-wa/10 px-4 py-3 font-semibold text-wa">Product added{{ $product->listed ? ' and live in the store' : '' }}.</p>
        @endif
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <p class="min-w-0 flex-1 truncate text-lg font-bold">{{ $product->name }}</p>
            @if ($product->listed)
                <a href="/products/{{ $product->slug }}" target="_blank" rel="noreferrer" class="btn btn-ghost">View in store ↗</a>
            @endif
            <form method="POST" action="{{ route('admin.products.duplicate', $product) }}" title="Make a hidden copy to add a similar product quickly">
                @csrf
                <button type="submit" class="btn btn-ghost">Duplicate</button>
            </form>
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                onsubmit="return confirm(@js('Delete "'.$product->name.'" for good? Old orders keep their copy of it. To take it off the store for now, untick "Show in store" instead.'))">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-ghost text-rec">Delete product</button>
            </form>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
        x-data="{ pending: false }" @submit="pending = true" class="pb-24">
        @csrf
        @if ($product)
            @method('PUT')
        @endif

        <div class="grid gap-5 lg:grid-cols-[1.4fr_1fr]">
            <div class="space-y-5">
                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Basics</legend>
                    <div>
                        <label for="name" class="mb-1.5 block font-semibold">Product name</label>
                        <input id="name" name="name" required maxlength="200" value="{{ old('name', $product?->name) }}" class="field">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="brand" class="mb-1.5 block font-semibold">Brand</label>
                            <input id="brand" name="brand" required maxlength="80" list="brand-options" value="{{ old('brand', $product?->brand) }}" class="field">
                            <datalist id="brand-options">
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label for="seller" class="mb-1.5 block font-semibold">Sold by <span class="font-normal text-muted">(optional)</span></label>
                            <input id="seller" name="seller" maxlength="120" value="{{ old('seller', $product?->seller) }}" placeholder="{{ config('site.name') }}" class="field">
                            <p class="mt-1 text-sm text-muted">Leave empty when you sell it yourself.</p>
                        </div>
                        <div>
                            <label for="category" class="mb-1.5 block font-semibold">Category</label>
                            @php($currentCategory = old('category', $product?->category))
                            <select id="category" name="category" required class="field">
                                <option value="" disabled @selected(! $currentCategory)>Choose…</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}" @selected($currentCategory === $category->slug)>{{ $category->label }}</option>
                                @endforeach
                            </select>
                            @if ($categories->isEmpty())
                                <p class="mt-1 text-sm text-muted">Add a category first under Categories.</p>
                            @endif
                        </div>
                    </div>
                    <div>
                        <label for="slug" class="mb-1.5 block font-semibold">Web address</label>
                        <div class="flex items-center rounded-lg border-[1.5px] border-line bg-paper pl-3 focus-within:border-ink">
                            <span class="shrink-0 font-mono text-sm text-muted">/products/</span>
                            <input id="slug" name="slug" maxlength="120" value="{{ old('slug', $product?->slug) }}" placeholder="made-from-the-name"
                                class="h-12 w-full min-w-0 bg-white px-2 font-mono text-sm outline-none">
                        </div>
                        <p class="mt-1 text-sm text-muted">
                            {{ $product ? "Changing this changes the product's link, so old shared links stop working." : 'Leave empty to make one from the name.' }}
                        </p>
                    </div>
                </fieldset>

                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Price</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="price" class="mb-1.5 block font-semibold">Selling price (₹)</label>
                            <input id="price" name="price" required inputmode="numeric" pattern="[0-9,₹ ]+" value="{{ old('price', $product?->price) }}" class="field font-mono">
                        </div>
                        <div>
                            <label for="mrp" class="mb-1.5 block font-semibold">MRP (₹), optional</label>
                            <input id="mrp" name="mrp" inputmode="numeric" pattern="[0-9,₹ ]*" value="{{ old('mrp', $product?->mrp) }}" class="field font-mono">
                            <p class="mt-1 text-sm text-muted">Shown struck through with the % off.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="dealer_price" class="mb-1.5 block font-semibold">Dealer price (₹), optional</label>
                            <input id="dealer_price" name="dealer_price" inputmode="numeric" pattern="[0-9,₹ ]*" value="{{ old('dealer_price', $product?->dealer_price) }}" class="field font-mono sm:max-w-[calc(50%-0.5rem)]">
                            <p class="mt-1 text-sm text-muted">Only approved dealers see this, in their dealer panel. Empty: dealers pay the selling price.</p>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Description</legend>
                    <div>
                        <label for="summary" class="mb-1.5 block font-semibold">Short description</label>
                        <textarea id="summary" name="summary" rows="3" maxlength="500" class="field">{{ old('summary', $product?->summary) }}</textarea>
                        <p class="mt-1 text-sm text-muted">One or two sentences under the product name.</p>
                    </div>
                    <div>
                        <label for="highlights" class="mb-1.5 block font-semibold">Key features</label>
                        <textarea id="highlights" name="highlights" rows="5" placeholder="5MP Ultra HD picture&#10;Night vision up to 30 m" class="field">{{ old('highlights', $product ? implode("\n", $product->highlights) : '') }}</textarea>
                        <p class="mt-1 text-sm text-muted">One feature per line. Shown as a tick list.</p>
                    </div>
                    <div>
                        <label for="specs" class="mb-1.5 block font-semibold">Specifications</label>
                        <textarea id="specs" name="specs" rows="6" placeholder="Resolution: 5MP&#10;Weatherproofing: IP67" class="field font-mono text-sm">{{ old('specs', $product ? implode("\n", array_map(fn ($spec) => "{$spec[0]}: {$spec[1]}", $product->specs)) : '') }}</textarea>
                        <p class="mt-1 text-sm text-muted">One per line as "Label: Value". Shown as a table.</p>
                    </div>
                </fieldset>
            </div>

            <div class="space-y-5">
                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Status</legend>
                    @foreach ([
                        ['listed', 'Show in store', 'Untick to hide it without deleting.', $product?->listed ?? true],
                        ['in_stock', 'In stock', 'Out of stock products stay visible but cannot be ordered.', $product?->in_stock ?? true],
                        ['featured', 'Popular pick', 'Shown on the home page.', $product?->featured ?? false],
                    ] as [$name, $label, $hint, $default])
                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" name="{{ $name }}" value="1" @checked($checked($name, $default)) class="mt-1 h-5 w-5 shrink-0 accent-ink">
                            <span>
                                <span class="block font-semibold">{{ $label }}</span>
                                <span class="block text-sm text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Photos</legend>
                    @if ($product && count($product->images) > 0)
                        <div>
                            <p class="mb-2 text-sm text-muted">Choose the main photo. Tick Remove to delete a photo when you save.</p>
                            <ul class="grid grid-cols-3 gap-2">
                                @foreach ($product->images as $index => $url)
                                    <li class="rounded-lg border border-line bg-white p-1.5">
                                        <span class="relative block aspect-square">
                                            <img src="{{ image_path($url) }}" alt="Photo {{ $index + 1 }}" loading="lazy" class="absolute inset-0 h-full w-full object-contain">
                                        </span>
                                        <label class="mt-1.5 flex items-center gap-1.5 text-xs font-medium">
                                            <input type="radio" name="mainImage" value="{{ $url }}" @checked($index === 0) class="accent-ink"> Main
                                        </label>
                                        <label class="mt-1 flex items-center gap-1.5 text-xs font-medium text-rec">
                                            <input type="checkbox" name="removeImage[]" value="{{ $url }}" class="accent-rec"> Remove
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div x-data="photoPicker">
                        <label for="newImages" class="mb-1.5 block font-semibold">Add photos</label>
                        <input id="newImages" name="newImages[]" type="file" accept="image/jpeg,image/png,image/webp" multiple @change="pick($event)"
                            class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-ink file:px-4 file:py-2.5 file:font-semibold file:text-white">
                        <p class="mt-1 text-sm text-muted">JPG, PNG or WebP, up to 8 MB each and 8 at a time.</p>
                        <ul x-show="previews.length > 0" x-cloak class="mt-3 grid grid-cols-4 gap-2">
                            <template x-for="url in previews" :key="url">
                                <li class="relative aspect-square overflow-hidden rounded-lg border border-line bg-white">
                                    <img :src="url" alt="" class="absolute inset-0 h-full w-full object-contain">
                                </li>
                            </template>
                        </ul>
                    </div>
                </fieldset>

                @if ($videos->isNotEmpty())
                    <fieldset class="{{ $section }}">
                        <legend class="eyebrow px-1 text-muted">Video</legend>
                        <div>
                            <label for="video" class="mb-1.5 block font-semibold">Product video</label>
                            @php($video = old('video', $product?->video))
                            <select id="video" name="video" class="field">
                                <option value="">No video</option>
                                @foreach ($videos as $option)
                                    <option value="{{ $option }}" @selected($video === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-sm text-muted">Shown after the photos. Add new videos as .mp4 (with a .jpg cover of the same name) to public/videos.</p>
                        </div>
                    </fieldset>
                @endif

                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Camera options</legend>
                    <p class="text-sm text-muted">Used by the shop filters. Leave empty for non-camera products.</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="camera_type" class="mb-1.5 block font-semibold">Type</label>
                            @php($cameraType = old('camera_type', $product?->camera_type))
                            <select id="camera_type" name="camera_type" class="field">
                                <option value="">None</option>
                                @foreach (['Bullet', 'Dome'] as $option)
                                    <option value="{{ $option }}" @selected($cameraType === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="connection_type" class="mb-1.5 block font-semibold">Signal</label>
                            @php($connection = old('connection_type', $product?->connection_type))
                            <select id="connection_type" name="connection_type" class="field">
                                <option value="">None</option>
                                @foreach (['HD', 'IP'] as $option)
                                    <option value="{{ $option }}" @selected($connection === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Tax (for invoices)</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="hsn" class="mb-1.5 block font-semibold">HSN code</label>
                            <input id="hsn" name="hsn" inputmode="numeric" maxlength="8" value="{{ old('hsn', $product?->hsn) }}" placeholder="8525" class="field font-mono">
                        </div>
                        <div>
                            <label for="gst_rate" class="mb-1.5 block font-semibold">GST rate</label>
                            @php($gst = (string) old('gst_rate', \App\Services\InvoiceMath::rateKey((float) ($product?->gst_rate ?? 18))))
                            <select id="gst_rate" name="gst_rate" class="field">
                                @foreach (\App\Http\Controllers\Admin\InvoiceController::GST_RATES as $rate)
                                    <option value="{{ $rate }}" @selected($gst === (string) $rate)>{{ $rate }}%</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="text-sm text-muted">Filled in automatically when you add this product to an invoice.</p>
                </fieldset>

                <fieldset class="{{ $section }}">
                    <legend class="eyebrow px-1 text-muted">Display order</legend>
                    <div>
                        <label for="sort_order" class="mb-1.5 block font-semibold">Position</label>
                        <input id="sort_order" name="sort_order" inputmode="numeric" value="{{ old('sort_order', $product?->sort_order) }}" class="field font-mono">
                        <p class="mt-1 text-sm text-muted">Lower numbers show first. Leave empty to add at the end.</p>
                    </div>
                </fieldset>
            </div>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 backdrop-blur lg:left-60">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <button type="submit" :disabled="pending" class="btn btn-signal"
                    x-text="pending ? 'Saving…' : @js($product ? 'Save changes' : 'Add product')">{{ $product ? 'Save changes' : 'Add product' }}</button>
                <a href="/admin/products" class="btn btn-ghost">Cancel</a>
                <p aria-live="polite" class="min-w-0 flex-1 text-sm font-medium" x-show="!pending">
                    @if (session('error'))
                        <span class="text-rec">{{ session('error') }}</span>
                    @elseif (session('saved'))
                        <span class="text-wa">{{ session('saved') }}</span>
                    @endif
                </p>
            </div>
        </div>
    </form>
@endsection
