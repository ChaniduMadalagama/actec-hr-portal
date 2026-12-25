<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#151735">
    <title>{{ $site['seo']['title'] ?? 'KCK Ref & Air Conditioners | AC Repair & Refrigeration Services' }}</title>
    <meta name="description" content="{{ $site['seo']['description'] ?? 'Professional AC repair, inverter installation, preventative maintenance, and commercial refrigeration services across Sri Lanka.' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Saira+Semi+Condensed:wght@500;600;700;800&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,500,0,0&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('site/site.css') }}">
</head>
<body>
<a class="kck-skip" href="#kck-main">Skip to main content</a>

@include('site.partials.topbar-header', ['site' => $site])

<main id="kck-main" tabindex="-1">
    @yield('content')
</main>

@include('site.partials.footer', ['site' => $site])

<button type="button" id="kckScrollTop" class="kck-scroll-top" aria-label="Scroll back to top">
    <span class="material-symbols-outlined" aria-hidden="true">keyboard_arrow_up</span>
</button>

<script src="{{ asset('site/site.js') }}" defer></script>
</body>
</html>
