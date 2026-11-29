<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Animaties alleen met JavaScript: zonder JS (en voor crawlers) blijft alles zichtbaar --}}
    <script>document.documentElement.classList.add('js')</script>
    <title>{{ $seo['title'] }}</title>
    @if(!empty($seo['description']))
        <meta name="description" content="{{ $seo['description'] }}">
    @endif
    @if(!empty($seo['noindex']))
        <meta name="robots" content="noindex">
    @endif
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Social previews (WhatsApp, Facebook, LinkedIn) --}}
    <meta property="og:site_name" content="Brasserie Hafenstube">
    <meta property="og:locale" content="nl_NL">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $seo['title'] }}">
    @if(!empty($seo['description']))
        <meta property="og:description" content="{{ $seo['description'] }}">
    @endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ url($seo['image'] ?? '/img/brasserie-4.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">

    <meta name="theme-color" content="#231f20">
    <link rel="icon" href="/favicon.png">
    <link rel="apple-touch-icon" href="/favicon.png">
    @stack('head')
    @foreach($schemas as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach
    @vite('resources/js/app.js')
</head>
<body class="@yield('body-class')">
    <a href="#main" class="skip">Naar inhoud</a>
    @include('partials.header')
    <main id="main">
        @yield('content')
    </main>
    @include('partials.footer')
</body>
</html>
