@extends('layouts.market', ['classic' => true])

@use('App\Models\DealerApplication')

@section('title', 'Dealer Registration')
@section('description', 'Become a dealer with LookOn by Krishna Enterprises in Rewa: dealer pricing on CCTV, mobile and computer accessories, priority supply and installation support.')

@php
    $site = config('site');
    $heroPoints = ['Best Dealer Margins', 'Genuine Stock', 'Bulk Orders'];
    $heroPhotos = ['dynexa-twin-dome', 'eyesera-5mp-dome-photo', 'dynexa-twin-bullet'];
    $steps = ['Business Details', 'Documents', 'Review & Submit'];

    // Full class names, so Tailwind finds them in this file.
    $cards = [
        'cctv' => ['icon' => 'camera', 'text' => 'CCTV Cameras, DVR / NVR, Complete Kits', 'dot' => 'bg-ink text-white', 'on' => 'border-ink bg-[#eef2fa] ring-1 ring-ink', 'tick' => 'bg-ink'],
        'mobile' => ['icon' => 'smartphone', 'text' => 'Chargers & Cables, Earphones, Power Banks', 'dot' => 'bg-[#ea7a0c] text-white', 'on' => 'border-[#ea7a0c] bg-[#fff4e2] ring-1 ring-[#ea7a0c]', 'tick' => 'bg-[#ea7a0c]'],
        'computer' => ['icon' => 'monitor', 'text' => 'Laptops, Monitors, Keyboards & Mice', 'dot' => 'bg-[#1d4ed8] text-white', 'on' => 'border-[#1d4ed8] bg-[#eef3ff] ring-1 ring-[#1d4ed8]', 'tick' => 'bg-[#1d4ed8]'],
    ];
    $why = [
        ['icon' => 'tag', 'title' => 'Dealer Pricing in 3 Categories', 'text' => 'Special margins on CCTV, mobile and computer accessories.'],
        ['icon' => 'truck', 'title' => 'Priority Supply', 'text' => "Fast stock dispatch across {$site['city']} & MP."],
        ['icon' => 'headset', 'title' => 'CCTV Installation Support', 'text' => 'Technical help and training for your team.'],
        ['icon' => 'star', 'title' => 'Marketing Support', 'text' => 'Catalogues, banners and price lists per category.'],
    ];
    $deskNumber = substr($site['whatsapp'], -10);
    $deskLabel = substr($deskNumber, 0, 5).' '.substr($deskNumber, 5);

    $oldCats = old('categories', []);
    $initial = [
        'cats' => is_array($oldCats) ? array_values(array_filter($oldCats, 'is_string')) : [],
        'business_name' => (string) old('business_name', $prefill['business_name']),
        'owner_name' => (string) old('owner_name', $prefill['owner_name']),
        'business_type' => (string) old('business_type', 'Retailer'),
        'mobile' => (string) old('mobile', $prefill['mobile']),
        'email' => (string) old('email', $prefill['email']),
        'city' => (string) old('city', $site['city']),
        'address' => (string) old('address', ''),
        'terms' => (bool) old('terms'),
    ];
    $oldVolumes = old('volume', []);
    $oldVolumes = is_array($oldVolumes) ? $oldVolumes : [];
    $input = 'field';
    $bad = 'field !border-rec';
@endphp

@section('content')
    {{-- Hero --}}
    <section class="on-ink relative overflow-hidden bg-ink text-white">
        <div aria-hidden="true" class="grid-texture absolute inset-0 opacity-60"></div>
        <div class="wrap relative grid items-center gap-8 py-12 md:grid-cols-[1.2fr_1fr] lg:py-14">
            <div>
                <h1 class="display text-4xl sm:text-5xl">Dealer Registration</h1>
                <p class="mt-3 text-lg font-semibold text-white/85">Partner with us for CCTV, mobile and computer accessories</p>
                <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-3 text-sm font-semibold">
                    @foreach ($heroPoints as $point)
                        <li class="flex items-center gap-2"><span class="grid h-5 w-5 place-items-center rounded-full bg-signal text-ink"><x-icon name="check" :size="13" /></span> {{ $point }}</li>
                    @endforeach
                </ul>
            </div>
            <div aria-hidden="true" class="relative hidden h-44 md:block">
                @foreach ($heroPhotos as $index => $photo)
                    <span class="absolute top-1/2 grid h-36 w-36 -translate-y-1/2 place-items-center overflow-hidden rounded-2xl bg-white p-2 shadow-2xl shadow-black/40 lg:h-40 lg:w-40 {{ ['left-0 -rotate-6', 'left-[30%] z-10 -translate-y-[58%] scale-110', 'left-[60%] rotate-6'][$index] }}">
                        <img src="{{ image_path($photo) }}" alt="" class="h-full w-full object-contain">
                    </span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="wrap pt-6 text-sm">
        <ol class="flex items-center gap-2 text-muted">
            <li><a href="/" class="inline-flex items-center gap-1.5 hover:text-ink"><x-icon name="store" :size="15" /> Home</a></li>
            <li aria-hidden="true">›</li>
            <li aria-current="page" class="font-semibold text-ink">Dealer Registration</li>
        </ol>
    </nav>

    <div class="wrap grid items-start gap-6 py-6 lg:grid-cols-[1fr_22rem] lg:pb-16">
        <div class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-7">
            @if ($submitted)
                {{-- Sent --}}
                <div class="py-8 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[#e3f4eb] text-wa"><x-icon name="check" :size="34" /></span>
                    <h2 class="display mt-5 text-3xl">Application received</h2>
                    <p class="mt-2 text-muted">Thank you, {{ $submitted['name'] }}. Your application number is</p>
                    <p class="mt-2 font-mono text-3xl font-semibold">{{ $submitted['number'] }}</p>
                    <p class="mx-auto mt-4 max-w-md text-muted">Our dealer desk will check your details and call you on your mobile number with the dealer price list and next steps.</p>
                    <div class="mt-7 flex flex-wrap justify-center gap-3">
                        <a href="{{ wa('dealer_sent', ['sections' => ['🧾 Application' => ['Application no.' => $submitted['number'], 'Name' => $submitted['name']]], 'link' => null]) }}" target="_blank" rel="noreferrer" class="btn btn-wa"><x-icon name="whatsapp" /> Message the dealer desk</a>
                        <a href="/shop" class="btn btn-ghost">Browse products</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('dealer.store') }}" enctype="multipart/form-data"
                    x-data="dealerForm(@js($initial))" @submit="submit($event)">
                    @csrf

                    {{-- Steps: they follow what is filled in. --}}
                    <ol class="grid grid-cols-3 gap-2 sm:gap-3">
                        @foreach ($steps as $index => $label)
                            <li :class="step === {{ $index + 1 }} ? 'border-signal bg-[#fff6d6] text-ink' : (step > {{ $index + 1 }} ? 'border-[#cfe9db] bg-[#effaf3] text-ink' : 'border-line bg-paper text-muted')"
                                :aria-current="step === {{ $index + 1 }} ? 'step' : null"
                                class="flex items-center gap-2 rounded-lg border px-2.5 py-2 text-xs font-semibold transition-colors sm:px-3 sm:text-sm">
                                <span :class="step === {{ $index + 1 }} ? 'bg-ink text-white' : (step > {{ $index + 1 }} ? 'bg-wa text-white' : 'bg-line text-muted')"
                                    class="grid h-6 w-6 shrink-0 place-items-center rounded-full text-xs">
                                    <span x-show="step <= {{ $index + 1 }}">{{ $index + 1 }}</span>
                                    <span x-show="step > {{ $index + 1 }}" x-cloak><x-icon name="check" :size="13" /></span>
                                </span>
                                <span class="leading-tight">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>

                    @if ($errors->any())
                        <div role="alert" class="mt-5 rounded-xl border border-rec/30 bg-[#fdecec] p-4 text-sm">
                            <p class="font-bold text-rec">Please check the highlighted fields.</p>
                            @error('form')<p class="mt-1">{{ $message }}</p>@enderror
                            <p class="mt-1 text-muted">For your safety, files are not kept after an error. Please attach your documents again.</p>
                        </div>
                    @endif

                    {{-- Categories --}}
                    <fieldset x-ref="categories" class="mt-6 border-t border-line pt-6">
                        <legend class="flex items-center gap-2 font-bold"><x-icon name="box" :size="18" class="text-ink-3" /> Which categories do you want to deal in? <span class="text-rec">*</span></legend>
                        <div class="mt-4 grid gap-3 md:grid-cols-3">
                            @foreach (DealerApplication::CATEGORIES as $key => $title)
                                <div :class="cats.includes(@js($key)) ? @js($cards[$key]['on']) : 'border-line bg-white hover:border-ink/30'" class="flex flex-col rounded-xl border p-4 transition-colors">
                                    <label class="flex cursor-pointer items-start justify-between gap-3">
                                        <span>
                                            <span class="grid h-10 w-10 place-items-center rounded-lg {{ $cards[$key]['dot'] }}"><x-icon :name="$cards[$key]['icon']" :size="19" /></span>
                                            <span class="mt-3 block font-bold">{{ $title }}</span>
                                            <span class="mt-1 block text-xs leading-relaxed text-muted">{{ $cards[$key]['text'] }}</span>
                                        </span>
                                        <input type="checkbox" name="categories[]" value="{{ $key }}" x-model="cats" @change="categoryError = ''"
                                            class="mt-1 h-5 w-5 shrink-0 cursor-pointer rounded accent-[#0b1b3f]">
                                    </label>
                                    <label class="mt-3 block">
                                        <span class="sr-only">Monthly volume for {{ $title }}</span>
                                        <select name="volume[{{ $key }}]" :disabled="!cats.includes(@js($key))" class="field !min-h-10 !py-1.5 text-sm disabled:opacity-60">
                                            <option value="">Monthly volume</option>
                                            @foreach (DealerApplication::VOLUMES as $volume)
                                                <option value="{{ $volume }}" @selected(($oldVolumes[$key] ?? '') === $volume)>{{ $volume }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <p x-show="categoryError" x-text="categoryError" x-cloak class="mt-2 text-sm font-semibold text-rec"></p>
                        @error('categories')<p class="mt-2 text-sm font-semibold text-rec">{{ $message }}</p>@enderror
                        @error('categories.*')<p class="mt-2 text-sm font-semibold text-rec">{{ $message }}</p>@enderror
                    </fieldset>

                    {{-- Business information --}}
                    <fieldset class="mt-7 border-t border-line pt-6">
                        <legend class="flex items-center gap-2 font-bold"><x-icon name="store" :size="18" class="text-ink-3" /> Business Information</legend>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">Business / Shop Name <span class="text-rec">*</span></span>
                                <input name="business_name" x-model="business_name" required maxlength="150" autocomplete="organization" placeholder="e.g. Sharma Electronics" class="{{ $errors->has('business_name') ? $bad : $input }}">
                                @error('business_name')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">Owner Name <span class="text-rec">*</span></span>
                                <input name="owner_name" x-model="owner_name" required maxlength="100" autocomplete="name" placeholder="Full name" class="{{ $errors->has('owner_name') ? $bad : $input }}">
                                @error('owner_name')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">Business Type <span class="text-rec">*</span></span>
                                <select name="business_type" x-model="business_type" required class="{{ $errors->has('business_type') ? $bad : $input }}">
                                    @foreach (DealerApplication::BUSINESS_TYPES as $type)
                                        <option>{{ $type }}</option>
                                    @endforeach
                                </select>
                                @error('business_type')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">GST Number <span class="font-normal text-muted">(optional)</span></span>
                                <input name="gstin" value="{{ is_string(old('gstin')) ? old('gstin') : '' }}" maxlength="20" placeholder="23ABCDE1234F1Z5" autocapitalize="characters" class="uppercase placeholder:normal-case {{ $errors->has('gstin') ? $bad : $input }}">
                                @error('gstin')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                        </div>
                    </fieldset>

                    {{-- Contact details --}}
                    <fieldset class="mt-7 border-t border-line pt-6">
                        <legend class="flex items-center gap-2 font-bold"><x-icon name="phone" :size="18" class="text-ink-3" /> Contact Details</legend>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">Mobile Number <span class="text-rec">*</span></span>
                                <input name="mobile" type="tel" x-model="mobile" required inputmode="tel" autocomplete="tel" placeholder="+91 98XXXXXXXX" class="{{ $errors->has('mobile') ? $bad : $input }}">
                                @error('mobile')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">WhatsApp Number</span>
                                <input name="whatsapp" type="tel" value="{{ is_string(old('whatsapp')) ? old('whatsapp') : '' }}" inputmode="tel" placeholder="Same as mobile" class="{{ $errors->has('whatsapp') ? $bad : $input }}">
                                @error('whatsapp')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">Email Address <span class="text-rec">*</span></span>
                                <input name="email" type="email" x-model="email" required maxlength="150" autocomplete="email" placeholder="dealer@example.com" class="{{ $errors->has('email') ? $bad : $input }}">
                                @error('email')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-semibold">City <span class="text-rec">*</span></span>
                                <input name="city" x-model="city" required maxlength="80" autocomplete="address-level2" placeholder="{{ $site['city'] }}" class="{{ $errors->has('city') ? $bad : $input }}">
                                @error('city')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                            <label class="block sm:col-span-2">
                                <span class="mb-1.5 block text-sm font-semibold">Full Shop Address <span class="text-rec">*</span></span>
                                <textarea name="address" x-model="address" required maxlength="500" rows="3" autocomplete="street-address" placeholder="Shop no., market, area, district, PIN" class="{{ $errors->has('address') ? $bad : $input }}"></textarea>
                                @error('address')<span class="mt-1 block text-xs font-semibold text-rec">{{ $message }}</span>@enderror
                            </label>
                        </div>
                    </fieldset>

                    {{-- Documents --}}
                    <fieldset class="mt-7 border-t border-line pt-6">
                        <legend class="flex items-center gap-2 font-bold"><x-icon name="arrow" :size="18" class="-rotate-90 text-ink-3" /> Upload Documents <span class="text-sm font-normal text-muted">(optional, helps us approve faster)</span></legend>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ([['gst_doc', 'GST Certificate / Shop License', 'PDF, JPG up to 5 MB', ['pdf', 'jpg', 'jpeg', 'png'], '.pdf,.jpg,.jpeg,.png', 'box'], ['shop_photo', 'Shop Photo (front)', 'JPG, PNG up to 5 MB', ['jpg', 'jpeg', 'png'], '.jpg,.jpeg,.png', 'camera']] as [$field, $label, $hint, $exts, $accept, $icon])
                                <div>
                                    <label x-data="{ over: false }" @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; dropFile(@js($field), $event, @js($exts))"
                                        :class="over ? 'border-ink bg-[#eef2fa]' : (files[@js($field)] ? 'border-wa bg-[#effaf3]' : 'border-[#b9c5dc] bg-[#f7f9fd] hover:border-ink/50')"
                                        class="flex min-h-36 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-5 text-center transition-colors">
                                        <input type="file" name="{{ $field }}" x-ref="{{ $field }}" accept="{{ $accept }}" @change="pickFile(@js($field), $event.target, @js($exts))" class="sr-only">
                                        <span class="grid h-10 w-10 place-items-center rounded-full bg-white text-ink-3 shadow-sm"><x-icon :name="$icon" :size="19" /></span>
                                        <span class="mt-2 text-sm font-bold">{{ $label }}</span>
                                        <span x-show="!files[@js($field)]" class="mt-1 text-xs text-muted">Drag &amp; drop or <span class="font-semibold text-ink-3 underline">browse</span> · {{ $hint }}</span>
                                        <span x-show="files[@js($field)]" x-cloak class="mt-1 flex max-w-full items-center gap-1.5 text-xs font-semibold text-[#0a6f3c]">
                                            <x-icon name="check" :size="13" /> <span x-text="files[@js($field)]" class="truncate"></span>
                                        </span>
                                    </label>
                                    <button type="button" x-show="files[@js($field)]" x-cloak @click="clearFile(@js($field))" class="mt-1.5 text-xs font-semibold text-muted underline hover:text-ink">Remove file</button>
                                    <p x-show="fileErrors[@js($field)]" x-text="fileErrors[@js($field)]" x-cloak class="mt-1.5 text-xs font-semibold text-rec"></p>
                                    @error($field)<p class="mt-1.5 text-xs font-semibold text-rec">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Submit --}}
                    <div class="mt-7 flex flex-col gap-4 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                                <input type="checkbox" name="terms" value="1" x-model="terms" required class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-[#0b1b3f]">
                                <span>I agree to the dealer terms &amp; conditions and confirm the details are correct.</span>
                            </label>
                            @error('terms')<p class="mt-1 text-xs font-semibold text-rec">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" :disabled="submitting" class="btn btn-signal shrink-0 disabled:cursor-wait disabled:opacity-70">
                            <span x-text="submitting ? 'Sending…' : 'Submit Application'">Submit Application</span> <x-icon name="arrow" :size="18" />
                        </button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-5 lg:sticky lg:top-28">
            <div class="on-ink rounded-2xl bg-ink p-6 text-white">
                <h2 class="text-lg font-bold">Why Partner With Us?</h2>
                <ul class="mt-5 space-y-5">
                    @foreach ($why as $item)
                        <li class="flex gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-white/10 text-signal"><x-icon :name="$item['icon']" :size="19" /></span>
                            <span>
                                <span class="block font-bold">{{ $item['title'] }}</span>
                                <span class="mt-0.5 block text-sm text-white/70">{{ $item['text'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-2xl border border-[#f5dfa0] bg-[#fff6d6] p-6">
                <h2 class="text-lg font-bold">Need help registering?</h2>
                <p class="text-sm text-muted">Call our dealer desk</p>
                <a href="tel:+91{{ $deskNumber }}" class="mt-3 inline-flex items-center gap-2 font-mono text-2xl font-semibold hover:underline"><x-icon name="phone" :size="20" /> {{ $deskLabel }}</a>
                <a href="{{ wa('dealer_join') }}" target="_blank" rel="noreferrer" class="btn btn-wa mt-4 w-full"><x-icon name="whatsapp" /> WhatsApp Dealer Desk</a>
            </div>
        </aside>
    </div>
@endsection
