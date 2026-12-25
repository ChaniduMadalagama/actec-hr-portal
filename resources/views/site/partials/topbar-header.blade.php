@php
    $brand = $site['brand'] ?? [];
    $topbar = $site['topbar'] ?? [];
@endphp

<div class="kck-topbar">
    <div class="kck-topbar__promo">
        <span class="material-symbols-outlined" aria-hidden="true">verified</span>
        <span>{{ $topbar['promo_text'] ?? 'We do not charge hidden callout fees' }}</span>
    </div>
    <div class="kck-topbar__info">
        @if(!empty($topbar['hours']))
            <span class="kck-topbar__item">
                <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                <span>{{ $topbar['hours'] }}</span>
            </span>
        @endif
        @if(!empty($topbar['location']))
            <span class="kck-topbar__item">
                <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                <span>{{ $topbar['location'] }}</span>
            </span>
        @endif
        @if(!empty($topbar['email']))
            <a class="kck-topbar__item" href="mailto:{{ $topbar['email'] }}">
                <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                <span>{{ $topbar['email'] }}</span>
            </a>
        @endif
        <a class="kck-topbar__portal" href="{{ $brand['portal_url'] ?? '/admin' }}">
            <span class="material-symbols-outlined" style="font-size: 17px;" aria-hidden="true">admin_panel_settings</span>
            <span>Admin Portal</span>
        </a>
    </div>
</div>

<header class="kck-header">
    <a class="kck-brand" href="{{ url('/') }}">
        <svg width="46" height="46" viewBox="0 0 48 48" fill="none" aria-hidden="true">
            <path d="M24 4A20 20 0 0 0 4 24h8a12 12 0 0 1 12-12V4Z" fill="#ff6600"/>
            <path d="M4 24a20 20 0 0 0 20 20v-8a12 12 0 0 1-12-12H4Z" fill="#ff6600" opacity="0.85"/>
            <path d="M24 4v8a12 12 0 0 1 12 12h8A20 20 0 0 0 24 4Z" fill="#2371ff"/>
            <path d="M36 24a12 12 0 0 1-12 12v8a20 20 0 0 0 20-20h-8Z" fill="#151735"/>
            <circle cx="24" cy="24" r="6" fill="#ff6600"/>
        </svg>
        <span class="kck-brand__word">
            <span class="kck-brand__title">{{ $brand['name'] ?? 'KCK' }}</span>
            <span class="kck-brand__sub">{{ $brand['subname'] ?? 'Ref & Air Conditioners' }}</span>
        </span>
    </a>

    <nav id="kckPrimaryNav" class="kck-nav" aria-label="Primary navigation">
        <a href="#top">Home</a>
        <a href="#about">About</a>
        <a href="#services">Services</a>
        <a href="#projects">Projects</a>
        <a href="#packages">Packages</a>
        <a href="#estimate">Contact</a>
    </nav>

    <div class="kck-header__cta">
        <a class="kck-hotline" href="{{ $topbar['phone_href'] ?? 'tel:+94112550890' }}">
            <span class="kck-hotline__badge" aria-hidden="true">
                <span class="material-symbols-outlined">support_agent</span>
            </span>
            <span class="kck-hotline__text">
                <small>24/7 Service Desk</small>
                <strong>{{ $topbar['phone'] ?? '+94 11 255 0890' }}</strong>
            </span>
        </a>
        <a class="kck-btn kck-btn--white" href="#estimate">Free Estimate</a>
    </div>

    <button type="button" id="kckMenuToggle" class="kck-menu-toggle" aria-expanded="false" aria-controls="kckPrimaryNav" aria-label="Toggle navigation menu">
        <span class="material-symbols-outlined" aria-hidden="true">menu</span>
    </button>
</header>
