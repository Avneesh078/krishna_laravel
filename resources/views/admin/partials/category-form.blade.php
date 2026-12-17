{{-- Add ($category null) or edit one category. Old input and errors only refill the form that was sent. --}}
@php
    $prefix = $category ? "cat-{$category->id}" : 'cat-new';
    $mine = session('form') === $prefix;
    $value = fn ($key, $default) => $mine ? old($key, $default) : $default;
    $fixedSlug ??= false;
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
    x-data="{ pending: false, preview: null }" @submit="pending = true" class="space-y-4">
    @csrf
    @if ($category)
        @method('PUT')
    @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $prefix }}-label" class="mb-1.5 block font-semibold">Name</label>
            <input id="{{ $prefix }}-label" name="label" required minlength="2" maxlength="80" pattern=".*\S.*"
                value="{{ $value('label', $category?->label) }}" placeholder="e.g. DVR & NVR" class="field">
        </div>
        <div>
            <label for="{{ $prefix }}-slug" class="mb-1.5 block font-semibold">Web address</label>
            <div class="flex items-center rounded-lg border-[1.5px] border-line bg-paper pl-3 focus-within:border-ink">
                <span class="shrink-0 font-mono text-sm text-muted">?category=</span>
                <input id="{{ $prefix }}-slug" name="slug" maxlength="60" @readonly($fixedSlug) value="{{ $value('slug', $category?->slug) }}" placeholder="made-from-the-name"
                    class="h-12 w-full min-w-0 bg-white px-2 font-mono text-sm outline-none read-only:bg-paper read-only:text-muted">
            </div>
            <p class="mt-1 text-sm text-muted">
                @if ($fixedSlug)
                    Fixed: the main menu's Cameras link uses it.
                @elseif ($category)
                    Changing it moves the products with it, but old shared links stop working.
                @else
                    Leave empty to make one from the name.
                @endif
            </p>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-[1fr_8rem]">
        <div>
            <label for="{{ $prefix }}-blurb" class="mb-1.5 block font-semibold">Short line <span class="font-normal text-muted">(optional)</span></label>
            <input id="{{ $prefix }}-blurb" name="blurb" maxlength="160" value="{{ $value('blurb', $category?->blurb) }}" placeholder="Shown under the name on the home page" class="field">
        </div>
        <div>
            <label for="{{ $prefix }}-sort" class="mb-1.5 block font-semibold">Position</label>
            <input id="{{ $prefix }}-sort" name="sort_order" inputmode="numeric" pattern="-?[0-9]+" value="{{ $value('sort_order', $category?->sort_order) }}" placeholder="Last" class="field font-mono">
        </div>
    </div>

    <div class="flex flex-wrap items-start gap-4">
        @if ($category)
            <span class="relative block h-20 w-24 shrink-0 overflow-hidden rounded-lg border border-line bg-white">
                <img :src="preview ?? @js($category->photo)" src="{{ $category->photo }}" alt="" class="absolute inset-0 h-full w-full object-contain p-1">
            </span>
        @else
            <span x-show="preview" x-cloak class="relative block h-20 w-24 shrink-0 overflow-hidden rounded-lg border border-line bg-white">
                <img :src="preview" alt="" class="absolute inset-0 h-full w-full object-contain p-1">
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <label for="{{ $prefix }}-image" class="mb-1.5 block font-semibold">
                {{ $category?->image ? 'Replace photo' : 'Photo' }} <span class="font-normal text-muted">(optional)</span>
            </label>
            <input id="{{ $prefix }}-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                @change="preview && URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-ink file:px-4 file:py-2.5 file:font-semibold file:text-white">
            @if ($category?->image)
                <label class="mt-2 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="clear_image" value="1" class="h-4 w-4 accent-ink"> Remove this photo and use a product photo instead
                </label>
            @else
                <p class="mt-1 text-sm text-muted">Without a photo, the first product photo in the category is used.</p>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" :disabled="pending" class="btn btn-signal">{{ $category ? 'Save category' : 'Add category' }}</button>
        <p aria-live="polite" class="min-w-0 flex-1 text-sm font-medium">
            @if ($mine && session('error'))
                <span class="text-rec">{{ session('error') }}</span>
            @endif
        </p>
    </div>
</form>
