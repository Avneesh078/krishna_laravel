{{--
  Sign up and login pages of the marketplace: a navy panel on the left, the form on the right,
  without the header and footer. Sections: title, description, side, form.
--}}
@extends('layouts.base', ['titleSuffix' => config('site.full_name')])

@section('robots', 'noindex')

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&display=swap" rel="stylesheet">
    @vite('resources/css/market.css')
@endpush

@section('body')
    <div class="lo">
        <main class="lo-auth">
            <section class="lo-auth-side">
                @include('market.logo', ['dark' => true])
                @yield('side')
            </section>
            <section class="lo-auth-main">
                <div class="lo-auth-box">
                    @yield('form')
                </div>
            </section>
        </main>
    </div>
@endsection
