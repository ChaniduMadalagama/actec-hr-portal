@extends('layouts.public')

@section('content')
    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['services'] ?? 'OUR SERVICES',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Services'],
        ],
    ])

    <section class="kck-services-catalog">
        <div class="kck-container">
            <div class="kck-center-head">
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $site['services']['eyebrow'] ?? 'Our Services' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $site['services']['title'] ?? 'We provide complete cooling & refrigeration services' }}</h2>
            </div>

            <div class="kck-services-grid">
                @foreach($site['services']['items'] ?? [] as $item)
                    <article class="kck-service-card">
                        <div class="kck-service-card__media">
                            <img src="{{ $item['image'] ?? '' }}" alt="{{ $item['title'] ?? 'Service' }}" loading="lazy">
                            <div class="kck-service-card__icon-box" aria-hidden="true">
                                <span class="material-symbols-outlined">{{ $item['icon'] ?? 'ac_unit' }}</span>
                            </div>
                        </div>
                        <div class="kck-service-card__body">
                            <h3>{{ $item['title'] ?? '' }}</h3>
                            <p>{{ $item['summary'] ?? '' }}</p>
                            <div>
                                <a class="kck-btn kck-btn--orange" href="{{ url('/services/' . ($item['slug'] ?? '')) }}">
                                    <span>Read More</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kck-statement-band">
        <div class="kck-container">
            <h2>{{ $site['services']['statement_banner'] ?? 'Getting the job done right — residential, commercial & industrial cooling.' }}</h2>
            <a class="kck-btn kck-btn--orange" href="{{ url('/contact') }}">
                <span>Schedule Service</span>
            </a>
        </div>
    </section>

    @include('site.partials.why-packages', [
        'site' => array_merge($site, ['why_choose' => ['is_visible' => false]]),
    ])

    @include('site.partials.how-it-works', ['site' => $site])

    @include('site.partials.estimate', ['site' => $site])

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
