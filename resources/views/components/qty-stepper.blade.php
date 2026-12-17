{{--
  Minus / number / plus, inside an Alpine component. All props are Alpine expressions:
  value (the number), change (statement run with the new number as `next`),
  label (text for screen readers), min (minus is disabled at this value).
--}}
@props(['value', 'change', 'label', 'min' => '0'])
<div class="inline-flex items-center rounded-lg border-[1.5px] border-line bg-white">
    <button type="button" @click="(next => { {{ $change }} })(({{ $value }}) - 1)" :disabled="({{ $value }}) <= ({{ $min }})"
        class="grid h-10 w-10 place-items-center disabled:opacity-30" :aria-label="'Decrease quantity of ' + ({{ $label }})">
        <x-icon name="minus" :size="16" />
    </button>
    <span class="w-8 text-center font-mono text-sm font-medium" aria-live="polite" x-text="{{ $value }}"></span>
    <button type="button" @click="(next => { {{ $change }} })(({{ $value }}) + 1)" :disabled="({{ $value }}) >= $store.cart.MAX_QTY"
        class="grid h-10 w-10 place-items-center disabled:opacity-30" :aria-label="'Increase quantity of ' + ({{ $label }})">
        <x-icon name="plus" :size="16" />
    </button>
</div>
