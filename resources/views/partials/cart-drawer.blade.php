{{-- The cart, drawn from the Alpine cart store (resources/js/app.js). --}}
<dialog x-data="drawer(() => $store.cart.open, (open) => $store.cart.open = open)" class="drawer" aria-label="Shopping cart">
    <div class="flex h-full flex-col">
        <div class="flex h-[4.5rem] shrink-0 items-center justify-between border-b border-line px-5">
            <h2 class="display text-xl">
                Your cart <span x-show="$store.cart.count > 0" class="font-mono text-base text-muted" x-text="`(${$store.cart.count})`"></span>
            </h2>
            <button type="button" @click="$store.cart.open = false" class="-mr-2 grid h-11 w-11 place-items-center" aria-label="Close cart">
                <x-icon name="close" :size="24" />
            </button>
        </div>

        <template x-if="$store.cart.items.length === 0">
            <div class="flex flex-1 flex-col items-center justify-center gap-4 p-8 text-center">
                <span class="grid h-16 w-16 place-items-center rounded-full bg-paper text-muted">
                    <x-icon name="cart" :size="28" />
                </span>
                <p class="text-lg font-semibold">Your cart is empty</p>
                <p class="max-w-[18rem] text-muted">Not sure what you need? The Kit Builder works it out from your camera count.</p>
                <a href="/kit-builder" @click="$store.cart.open = false" class="btn btn-ink">Build a CCTV kit</a>
            </div>
        </template>

        <template x-if="$store.cart.items.length > 0">
            <div class="flex min-h-0 flex-1 flex-col">
                <ul class="flex-1 divide-y divide-line overflow-y-auto px-5">
                    <template x-for="line in $store.cart.items" :key="line.product.slug">
                        <li class="flex gap-3 py-4">
                            <a :href="`/products/${line.product.slug}`" @click="$store.cart.open = false"
                                class="relative h-20 w-20 shrink-0 overflow-hidden rounded-lg border border-line bg-white">
                                <img :src="line.product.image" alt="" class="absolute inset-0 h-full w-full object-contain">
                            </a>
                            <div class="min-w-0 flex-1">
                                <a :href="`/products/${line.product.slug}`" @click="$store.cart.open = false"
                                    class="line-clamp-2 text-sm font-semibold leading-snug" x-text="line.product.name"></a>
                                <p class="mt-0.5 font-mono text-sm" x-text="formatPrice(line.total)"></p>
                                <div class="mt-2 flex items-center justify-between">
                                    <x-qty-stepper value="line.qty" label="line.product.name" change="$store.cart.setQty(line.product.slug, next)" />
                                    <button type="button" @click="$store.cart.setQty(line.product.slug, 0)"
                                        class="grid h-10 w-10 place-items-center text-muted hover:text-rec" :aria-label="`Remove ${line.product.name}`">
                                        <x-icon name="trash" :size="18" />
                                    </button>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
                <div class="shrink-0 space-y-3 border-t border-line p-5">
                    <div class="flex items-baseline justify-between">
                        <span class="font-semibold">Subtotal</span>
                        <span class="font-mono text-xl font-semibold" x-text="formatPrice($store.cart.subtotal)"></span>
                    </div>
                    <p class="text-sm text-muted">We confirm stock, final price and delivery on WhatsApp before you pay.</p>
                    <a href="/checkout" @click="$store.cart.open = false" class="btn btn-signal w-full">Continue to checkout</a>
                </div>
            </div>
        </template>
    </div>
</dialog>
