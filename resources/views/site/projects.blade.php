@extends('layouts.public')

@section('content')
    @php
        $projects = $site['projects'] ?? [];
        $topbar = $site['topbar'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['projects'] ?? 'OUR PROJECTS',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Projects'],
        ],
    ])

    <section class="kck-projects">
        <div class="kck-container">
            <div class="kck-section-head">
                <div>
                    <div class="kck-eyebrow">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                            <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                        </svg>
                        <span>{{ $projects['eyebrow'] ?? 'Latest Projects' }}</span>
                    </div>
                    <h2 class="kck-section-title">{{ $projects['title'] ?? 'Our Recent Projects' }}</h2>
                </div>

                @if(!empty($projects['categories']))
                    <div class="kck-filters" role="group" aria-label="Filter projects by category">
                        @foreach($projects['categories'] as $catKey => $catLabel)
                            <button
                                type="button"
                                class="kck-filter-pill {{ $loop->first ? 'is-active' : '' }}"
                                data-project-filter="{{ $catKey }}"
                            >
                                {{ $catLabel }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="kck-projects__grid">
                @foreach($projects['items'] ?? [] as $proj)
                    <a
                        class="kck-project-card"
                        href="{{ url('/projects/' . ($proj['slug'] ?? '')) }}"
                        data-project-category="{{ $proj['category'] ?? 'installation' }}"
                    >
                        <img src="{{ $proj['image'] ?? '' }}" alt="{{ $proj['title'] ?? 'Project' }}" loading="lazy">
                        <div class="kck-project-card__label">
                            <span class="kck-project-card__cat">{{ $proj['category_label'] ?? 'HVAC' }}</span>
                            <h3>{{ $proj['title'] ?? '' }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="kck-split-band">
                <div class="kck-split-band__left">
                    <h3>{{ $projects['survey_title'] ?? 'Request a Project Site Survey' }}</h3>
                    <p style="color: #c5cee0; margin-bottom: 18px;">{{ $projects['survey_text'] ?? 'Planning an office VRF installation, hotel AC retrofit, or commercial walk-in cold room?' }}</p>
                    <a class="kck-btn kck-btn--blue" href="{{ url('/contact') }}">
                        <span>{{ $projects['survey_cta'] ?? 'Book Engineering Survey' }}</span>
                    </a>
                </div>
                <div class="kck-split-band__right">
                    <h3>{{ $projects['emergency_title'] ?? '24/7 Emergency Breakdown Hotline' }}</h3>
                    <p style="margin-bottom: 10px;">{{ $projects['emergency_text'] ?? 'Immediate dispatch for commercial chillers, cold storage, and AC failures.' }}</p>
                    <a href="tel:{{ preg_replace('/\s+/', '', $topbar['emergency_phone'] ?? '+94773652560') }}" style="font-family: var(--kck-font-display); font-size: 34px; font-weight: 800; color: #ffffff;">
                        {{ $topbar['emergency_phone'] ?? '+94 77 365 2560' }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    @include('site.partials.estimate', ['site' => $site])

    @include('site.partials.testimonials-blog', [
        'site' => array_merge($site, ['testimonials' => ['is_visible' => false]]),
    ])

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
