@extends('layouts.public')

@section('content')
    @php
        $topbar = $site['topbar'] ?? [];
        $allServices = $site['services']['items'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => strtoupper($service['short_title'] ?? $service['title'] ?? 'SERVICE DETAILS'),
        'image' => $service['image'] ?? null,
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Services', 'href' => url('/services')],
            ['label' => $service['short_title'] ?? $service['title'] ?? 'Details'],
        ],
    ])

    <section class="kck-inner-section">
        <div class="kck-container kck-sidebar-layout">
            <aside class="kck-sidebar" aria-label="Service navigation and contact">
                <div class="kck-side-card">
                    <h4>Our <span>Services</span></h4>
                    <nav class="kck-side-nav" aria-label="All services">
                        @foreach($allServices as $srv)
                            <a
                                href="{{ url('/services/' . ($srv['slug'] ?? '')) }}"
                                class="{{ ($srv['slug'] ?? '') === ($service['slug'] ?? '') ? 'is-current' : '' }}"
                            >
                                <span>{{ $srv['short_title'] ?? $srv['title'] }}</span>
                                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="kck-side-card">
                    <h4>Contact <span>Info</span></h4>
                    <div class="kck-side-contact">
                        @if(!empty($topbar['location']))
                            <div>
                                <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                                <span>{{ $topbar['location'] }}</span>
                            </div>
                        @endif
                        @if(!empty($topbar['phone']))
                            <div>
                                <span class="material-symbols-outlined" aria-hidden="true">call</span>
                                <a href="{{ $topbar['phone_href'] ?? '#' }}">{{ $topbar['phone'] }}</a>
                            </div>
                        @endif
                        @if(!empty($topbar['emergency_phone']))
                            <div>
                                <span class="material-symbols-outlined" aria-hidden="true">emergency</span>
                                <span>24/7: {{ $topbar['emergency_phone'] }}</span>
                            </div>
                        @endif
                        @if(!empty($topbar['email']))
                            <div>
                                <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                                <a href="mailto:{{ $topbar['email'] }}">{{ $topbar['email'] }}</a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="kck-side-card kck-side-card--dark">
                    <h4>Service <span>Brochures</span></h4>
                    <p style="font-size: 14px; color: #c5cee0; margin-bottom: 12px;">{{ $site['services']['brochures_text'] ?? 'Request our engineering specifications and annual maintenance rate card.' }}</p>
                    @foreach($site['services']['brochures'] ?? [
                        ['label' => 'Company Profile & Specs', 'href' => '/contact', 'icon' => 'picture_as_pdf'],
                        ['label' => 'AMC Service Packages', 'href' => '/pricing', 'icon' => 'description'],
                    ] as $doc)
                        <a class="kck-doc-btn" href="{{ url($doc['href'] ?? '/contact') }}">
                            <span class="material-symbols-outlined" aria-hidden="true">{{ $doc['icon'] ?? 'description' }}</span>
                            <span>{{ $doc['label'] ?? 'Brochure' }}</span>
                        </a>
                    @endforeach
                </div>
            </aside>

            <div class="kck-main-col">
                <img class="kck-detail-hero" src="{{ $service['image'] ?? '' }}" alt="{{ $service['title'] ?? 'Service' }}">

                <h2>{{ $service['title'] ?? '' }}</h2>
                @foreach($service['overview_paragraphs'] ?? [$service['summary'] ?? ''] as $para)
                    <p class="kck-prose-p">{{ $para }}</p>
                @endforeach

                <h3>Service Overview &amp; Technical Scope</h3>
                <p class="kck-prose-p">Every job is logged through our dispatch platform with calibrated testing instruments, clean indoor protection, and written post-service verification.</p>

                @if(!empty($service['gallery']))
                    <div class="kck-two-photos">
                        @foreach($service['gallery'] as $gImg)
                            <img src="{{ $gImg }}" alt="{{ $service['title'] ?? 'Service work' }}" loading="lazy">
                        @endforeach
                    </div>
                @endif

                @if(!empty($service['bullets']))
                    <ul class="kck-check-list">
                        @foreach($service['bullets'] as $bullet)
                            <li>
                                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                <span>{{ $bullet }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="kck-inline-form-box">
                    <h3>Book {{ $service['short_title'] ?? 'This Service' }} or Ask a Question</h3>
                    <form class="kck-form-grid" data-kck-inquiry-form>
                        <input class="kck-input" style="border: 1px solid var(--kck-border);" type="text" name="name" placeholder="Your Name" aria-label="Your Name" required>
                        <input class="kck-input" style="border: 1px solid var(--kck-border);" type="tel" name="phone" placeholder="Phone Number" aria-label="Phone Number" required>
                        <div class="kck-full">
                            <input class="kck-input" style="border: 1px solid var(--kck-border);" type="email" name="email" placeholder="Email Address (Optional)" aria-label="Email Address">
                        </div>
                        <div class="kck-full">
                            <textarea class="kck-input" style="border: 1px solid var(--kck-border);" name="message" placeholder="Describe your AC unit, cold room, or preferred visit date…" aria-label="Service details" required></textarea>
                        </div>
                        <div class="kck-full">
                            <button type="submit" class="kck-btn kck-btn--orange">Send Message</button>
                        </div>
                    </form>
                    <div class="kck-form-feedback" role="status" hidden></div>
                </div>
            </div>
        </div>
    </section>

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
