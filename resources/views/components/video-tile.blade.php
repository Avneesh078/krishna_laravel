@props(['file', 'title'])
<div x-data="videoTile" {{ $attributes->merge(['class' => 'relative overflow-hidden bg-black']) }}>
    <video x-ref="video" src="/videos/{{ $file }}.mp4" poster="/videos/{{ $file }}.jpg" preload="none" playsinline
        :controls="playing" aria-label="{{ $title }}" @pause="playing = false" @play="playing = true"
        class="h-full w-full object-contain"></video>
    <button type="button" x-show="!playing" @click="play()" aria-label="Play video: {{ $title }}"
        class="absolute inset-0 grid place-items-center bg-ink/10 transition-colors hover:bg-ink/30">
        <span class="grid h-14 w-14 place-items-center rounded-full bg-signal text-ink shadow-lg">
            <x-icon name="play" :size="24" />
        </span>
    </button>
</div>
