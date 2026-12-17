{{-- Admin pages without the sidebar: sign-in and "not found". --}}
@extends('layouts.base', ['titleSuffix' => 'LookOn Admin'])

@section('robots', 'noindex, nofollow')

@section('body')
    <main class="flex-1 bg-paper">
        @yield('content')
    </main>
@endsection
