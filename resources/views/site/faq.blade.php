@extends('layouts.public')

@section('content')
    @php
        $faqs = $site['faqs'] ?? [];
        $topbar = $site['topbar'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['faq'] ?? 'CLIENT QUERY',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Pages', 'href' => url('/about')],
            ['label' => 'FAQ'],
        ],
    ])

    <section class="kck-inner-section">
        <div class="kck-container kck-sidebar-layout">
            <aside class="kck-sidebar" aria-label="Free consultancy callout">
                <div class="kck-consult-card">
                    <h3>{{ $faqs['consult_title'] ?? 'Need Free Consultancy?' }}</h3>
                    <p>{{ $faqs['consult_text'] ?? 'Speak directly with a KCK HVAC & refrigeration engineer before booking.' }}</p>
                    <a class="kck-btn kck-btn--orange" href="{{ url('/contact') }}">
                        <span>Send Message</span>
                    </a>
                </div>

                <div class="kck-side-card">
                    <h4>24/7 <span>Emergency Desk</span></h4>
                    <p style="font-size: 14.5px; margin-bottom: 12px;">Immediate breakdown dispatch for homes, offices, and cold-storage facilities.</p>
                    <a href="tel:{{ preg_replace('/\s+/', '', $topbar['emergency_phone'] ?? '+94773652560') }}" style="font-family: var(--kck-font-display); font-size: 26px; font-weight: 800; color: var(--kck-orange);">
                        {{ $topbar['emergency_phone'] ?? '+94 77 365 2560' }}
                    </a>
                </div>
            </aside>

            <div class="kck-main-col">
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $faqs['eyebrow'] ?? 'Common Questions' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $faqs['title'] ?? 'Solutions for every cooling & refrigeration problem' }}</h2>

                <div class="kck-faq-list">
                    @foreach($faqs['items'] ?? [] as $faq)
                        <div class="kck-faq-item {{ $loop->first ? 'is-open' : '' }}" data-faq-item>
                            <button type="button" class="kck-faq-q" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                                <span>{{ $faq['question'] ?? '' }}</span>
                                <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                            </button>
                            <div class="kck-faq-a" {{ $loop->first ? '' : 'hidden' }}>
                                <p>{{ $faq['answer'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
