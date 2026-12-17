{{-- "Why buy here" strip shared by the category and product pages. --}}
@php
    $trust = [
        ['icon' => 'shield', 'title' => '100% Genuine', 'text' => 'Products'],
        ['icon' => 'truck', 'title' => 'Fast Delivery', 'text' => 'in '.config('site.city')],
        ['icon' => 'headset', 'title' => 'Expert Support', 'text' => '& Installation'],
        ['icon' => 'check', 'title' => 'Warranty', 'text' => 'As per brand'],
        ['icon' => 'tag', 'title' => 'Dealer & Bulk', 'text' => 'Order Facility'],
    ];
@endphp
<section aria-label="Why buy from us" class="wrap py-10 lg:py-14">
    <ul class="grid grid-cols-2 gap-5 rounded-2xl border border-line bg-[#f7f9fd] p-5 sm:grid-cols-3 lg:grid-cols-5 lg:p-6">
        @foreach ($trust as $item)
            <li class="flex items-center gap-3">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink-3 shadow-sm"><x-icon :name="$item['icon']" :size="22" /></span>
                <span class="leading-tight">
                    <span class="block font-bold">{{ $item['title'] }}</span>
                    <span class="block text-sm text-muted">{{ $item['text'] }}</span>
                </span>
            </li>
        @endforeach
    </ul>
</section>
