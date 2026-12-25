@extends('layouts.public')

@section('content')
    @php
        $topbar = $site['topbar'] ?? [];
        $contactPage = $site['contact_page'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['contact'] ?? 'CONTACT US',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Contact'],
        ],
    ])

    <section class="kck-inner-section">
        <div class="kck-container kck-contact-split">
            <div>
                <div class="kck-contact-agent">
                    <img src="{{ $contactPage['support_image'] ?? '' }}" alt="KCK customer dispatch support specialist">
                    <div class="kck-contact-agent__bar">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <span class="kck-why__badge" style="width: 46px; height: 46px;" aria-hidden="true">
                                <span class="material-symbols-outlined">support_agent</span>
                            </span>
                            <div>
                                <small style="display: block; color: #c5cee0; font-size: 12px;">24/7 Dispatch &amp; Quotes</small>
                                <strong style="font-family: var(--kck-font-display); font-size: 20px;">Direct Service Desk</strong>
                            </div>
                        </div>
                        <a class="kck-btn kck-btn--orange" style="height: 44px; padding: 0 22px; font-size: 16px;" href="{{ $topbar['phone_href'] ?? 'tel:+94112550890' }}">
                            <span>{{ $topbar['phone'] ?? '+94 11 255 0890' }}</span>
                        </a>
                    </div>
                </div>

                <div class="kck-side-card" style="margin-top: 24px;">
                    <h4>Office &amp; <span>Emergency Contacts</span></h4>
                    <div class="kck-side-contact">
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                            <span>{{ $topbar['location'] ?? 'Colombo & Islandwide Service, Sri Lanka' }}</span>
                        </div>
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">emergency</span>
                            <span>24/7 Emergency Breakdown: <strong>{{ $topbar['emergency_phone'] ?? '+94 77 365 2560' }}</strong></span>
                        </div>
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                            <a href="mailto:{{ $topbar['email'] ?? 'info@kckrefandairconditioners.lk' }}">{{ $topbar['email'] ?? 'info@kckrefandairconditioners.lk' }}</a>
                        </div>
                        <div>
                            <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                            <span>{{ $topbar['hours'] ?? 'Mon – Sat: 8:00 AM – 7:00 PM' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="kck-contact-card">
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $contactPage['eyebrow'] ?? 'Get in Touch' }}</span>
                </div>
                <h2 class="kck-section-title" style="margin-bottom: 24px;">{{ $contactPage['title'] ?? 'Have any question or need a free site consultation?' }}</h2>

                <form class="kck-form-grid" data-kck-inquiry-form>
                    <input class="kck-pill-input" type="text" name="name" placeholder="Your Name" aria-label="Your Name" autocomplete="name" required>
                    <input class="kck-pill-input" type="tel" name="phone" placeholder="Phone Number" aria-label="Phone Number" autocomplete="tel" required>
                    <div class="kck-full">
                        <input class="kck-pill-input" type="email" name="email" placeholder="Email Address" aria-label="Email Address" autocomplete="email">
                    </div>
                    <div class="kck-full">
                        <select class="kck-pill-input" name="subject" aria-label="Inquiry Subject">
                            @foreach($contactPage['subjects'] ?? ['AC Repair & Breakdown Callout', 'New Inverter AC Installation', 'Commercial Cold Room Inquiry', 'Annual Maintenance Contract (AMC)'] as $subj)
                                <option value="{{ $subj }}">{{ $subj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="kck-full">
                        <textarea class="kck-pill-input" name="message" placeholder="Tell us your location, equipment type, and issue…" aria-label="Message" required></textarea>
                    </div>
                    <div class="kck-full">
                        <button type="submit" class="kck-btn kck-btn--orange">
                            <span>Get Estimate</span>
                        </button>
                    </div>
                </form>
                <div class="kck-form-feedback" role="status" hidden></div>
            </div>
        </div>
    </section>

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
