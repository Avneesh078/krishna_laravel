{{-- Round social icons for the links set in config('site.social'). Shows nothing when none are set.
     $size: 'sm' (top bar) or 'md' (footer). --}}
@php
    $links = array_filter(config('site.social', []));
    $colors = ['facebook' => 'bg-[#1877f2]', 'youtube' => 'bg-[#ff0000]', 'instagram' => 'bg-[#e1306c]', 'linkedin' => 'bg-[#0a66c2]'];
    $small = ($size ?? 'md') === 'sm';
@endphp
@if ($links)
    <ul class="flex items-center {{ $small ? 'gap-1.5' : 'gap-2.5' }}">
        @foreach ($links as $network => $url)
            <li>
                <a href="{{ $url }}" target="_blank" rel="noreferrer" aria-label="{{ ucfirst($network) }}"
                    class="grid place-items-center rounded-full text-white transition-transform hover:scale-110 {{ $colors[$network] ?? 'bg-ink-3' }} {{ $small ? 'h-6 w-6' : 'h-9 w-9' }}">
                    <x-icon :name="$network" :size="$small ? 13 : 18" />
                </a>
            </li>
        @endforeach
    </ul>
@endif
