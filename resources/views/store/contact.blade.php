@extends('layouts.market', ['classic' => true])

@php($site = config('site'))

@section('title', 'Contact & Shop Location')
@section('description', 'Visit '.$site['full_name'].' near Janta College Gate, Anantpur, Rewa, or call and WhatsApp us.')

@section('content')
    <div class="wrap py-9 lg:py-12">
        <h1 class="display text-4xl sm:text-5xl">Visit or message us</h1>
        <p class="mb-8 mt-3 text-lg text-muted">See the cameras in person, or send us your requirement on WhatsApp.</p>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="space-y-6">
                <ul class="grid gap-3 sm:grid-cols-2">
                    <li class="rounded-xl border border-line bg-white p-5 sm:col-span-2">
                        <x-icon name="pin" class="text-ink-3" />
                        <p class="mt-2 font-bold">{{ $site['full_name'] }}</p>
                        <address class="mt-1 not-italic leading-relaxed text-muted">
                            {{ $site['address']['line1'] }}, {{ $site['address']['line2'] }}, {{ $site['address']['line3'] }}
                        </address>
                        <a href="{{ maps_url() }}" target="_blank" rel="noreferrer" class="mt-2 inline-block font-semibold underline decoration-signal decoration-[3px] underline-offset-4">Get directions</a>
                    </li>
                    @foreach ($site['phones'] as $phone)
                        <li>
                            <a href="tel:{{ $phone['tel'] }}" class="flex items-center gap-3 rounded-xl border border-line bg-white p-5 transition-colors hover:border-ink">
                                <x-icon name="phone" class="text-ink-3" />
                                <span class="font-mono font-semibold">{{ $phone['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li class="sm:col-span-2">
                        <a href="{{ wa('general') }}" target="_blank" rel="noreferrer" class="btn btn-wa w-full">
                            <x-icon name="whatsapp" /> Chat on WhatsApp
                        </a>
                    </li>
                </ul>
                <iframe title="Map showing {{ $site['full_name'] }}" src="{{ maps_embed_url() }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    class="h-80 w-full rounded-xl border border-line"></iframe>
            </div>
            <div class="on-ink h-fit rounded-2xl bg-ink p-5 sm:p-7">
                <h2 class="display mb-4 text-2xl text-white">Send an enquiry</h2>
                @include('partials.enquiry-form')
            </div>
        </div>
    </div>
@endsection
