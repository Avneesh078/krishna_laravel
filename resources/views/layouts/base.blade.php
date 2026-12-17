{{--
  The HTML shell shared by the store and the admin panel.
  Sections: title (page name), description, robots ("noindex" to hide), head (extra tags), body.
--}}
@php
    $pageTitle = trim($__env->yieldContent('title'));
    $fullName = config('site.full_name');
@endphp
<!DOCTYPE html>
<html lang="en" data-scroll-behavior="smooth" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071b3f">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ? $pageTitle.' | '.($titleSuffix ?? $fullName) : $fullName.' | CCTV Cameras, Installation & IT Accessories' }}</title>
    <meta name="description" content="@yield('description', 'CCTV cameras, power supplies, PoE switches and computer accessories in Rewa, with installation and service. Order online or on WhatsApp.')">
    @if (config('site.hide_from_search'))
        <meta name="robots" content="noindex, nofollow">
    @elseif (View::hasSection('robots'))
        <meta name="robots" content="@yield('robots')">
    @endif
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/lookon-touch.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&family=Archivo:wdth,wght@62..125,100..900&family=JetBrains+Mono:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-full flex-col">
    @yield('body')
</body>
</html>
