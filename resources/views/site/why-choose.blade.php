@extends('layouts.public')

@section('content')
    @php
        $why = $site['why_choose'] ?? [];
        $skills = $why['company_skills'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['why_choose'] ?? 'WHY CHOOSE US',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Pages', 'href' => url('/about')],
            ['label' => 'Why Choose Us'],
        ],
    ])

    <section class="kck-inner-section">
        <div class="kck-container kck-core-grid">
            <div>
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $why['core_eyebrow'] ?? 'Core Features' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $why['core_title'] ?? 'Making cooling technology work reliably for you' }}</h2>
                <p class="kck-prose-p">{{ $why['description'] ?? '' }}</p>
                <div style="margin-top: 28px;">
                    <a class="kck-btn kck-btn--blue" href="{{ url('/contact') }}">
                        <span>Contact Now</span>
                    </a>
                </div>
            </div>

            <div class="kck-core-cards">
                @foreach($why['core_features'] ?? [] as $feat)
                    <article class="kck-core-card">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $feat['icon'] ?? 'verified' }}</span>
                        <h3>{{ $feat['title'] ?? '' }}</h3>
                        <p>{{ $feat['description'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kck-dark-stats-band" aria-label="Performance metrics">
        <div class="kck-container kck-stats__grid">
            @foreach($site['stats']['items'] ?? [] as $stat)
                <div class="kck-dark-stat">
                    <div class="kck-dark-stat__circle" aria-hidden="true">
                        <span class="material-symbols-outlined">{{ $stat['icon'] ?? 'verified' }}</span>
                    </div>
                    <strong data-counter-target="{{ $stat['number'] ?? 0 }}" data-counter-suffix="{{ $stat['suffix'] ?? '' }}">
                        {{ ($stat['number'] ?? 0) . ($stat['suffix'] ?? '') }}
                    </strong>
                    <span>{{ $stat['label'] ?? '' }}</span>
                </div>
            @endforeach
        </div>
    </section>

    @include('site.partials.why-packages', [
        'site' => array_merge($site, ['packages' => ['is_visible' => false]]),
    ])

    @include('site.partials.how-it-works', ['site' => $site])

    @if(!empty($skills['bars']))
        <section class="kck-inner-section" style="padding-top: 20px;">
            <div class="kck-container kck-skill-split">
                <img class="kck-skill-split__img" src="{{ $skills['image'] ?? '' }}" alt="KCK diagnostic testing equipment" loading="lazy">
                <div>
                    <div class="kck-eyebrow">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                            <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                        </svg>
                        <span>{{ $skills['eyebrow'] ?? 'Company Skill' }}</span>
                    </div>
                    <h2 class="kck-section-title">{{ $skills['title'] ?? '' }}</h2>
                    @if(!empty($skills['description']))
                        <p class="kck-prose-p">{{ $skills['description'] }}</p>
                    @endif

                    <div class="kck-skill-bars">
                        @foreach($skills['bars'] as $bar)
                            <div>
                                <div class="kck-skill-bar__head">
                                    <span>{{ $bar['label'] ?? '' }}</span>
                                    <span>{{ $bar['percent'] ?? 90 }}%</span>
                                </div>
                                <div class="kck-skill-bar__track">
                                    <div class="kck-skill-bar__fill" style="width: {{ $bar['percent'] ?? 90 }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    @include('site.partials.testimonials-blog', [
        'site' => array_merge($site, ['testimonials' => ['is_visible' => false]]),
    ])

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
