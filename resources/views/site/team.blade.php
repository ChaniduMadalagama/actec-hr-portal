@extends('layouts.public')

@section('content')
    @php
        $team = $site['team'] ?? [];
        $skills = $site['why_choose']['company_skills'] ?? [];
    @endphp

    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['team'] ?? 'OUR TECHNICIANS',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Pages', 'href' => url('/about')],
            ['label' => 'Our Technicians'],
        ],
    ])

    <section class="kck-inner-section">
        <div class="kck-container">
            <div class="kck-center-head">
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $team['eyebrow'] ?? 'Technician Team' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $team['title'] ?? 'Our dedicated & certified field engineers' }}</h2>
            </div>

            <div class="kck-team-page-grid">
                @foreach($team['items'] ?? [] as $member)
                    <a class="kck-member kck-member--light" href="{{ url('/team/' . ($member['slug'] ?? '')) }}">
                        <div class="kck-member__visual">
                            @if(!empty($member['image']))
                                <img class="kck-member__photo" src="{{ $member['image'] }}" alt="{{ $member['name'] ?? 'Technician' }}" loading="lazy">
                            @else
                                <div class="kck-member__initials" aria-hidden="true">{{ $member['initials'] ?? 'KC' }}</div>
                            @endif
                        </div>
                        <div class="kck-member__body">
                            <h3>{{ $member['name'] ?? '' }}</h3>
                            <div class="kck-member__role">{{ $member['role'] ?? '' }}</div>
                            @if(!empty($member['specialty']))
                                <div class="kck-member__spec">{{ $member['specialty'] }}</div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kck-stats" aria-label="Team statistics">
        <div class="kck-container kck-stats__grid">
            @foreach($site['stats']['items'] ?? [] as $stat)
                <div class="kck-stat">
                    <div class="kck-stat__icon" aria-hidden="true">
                        <span class="material-symbols-outlined">{{ $stat['icon'] ?? 'verified' }}</span>
                    </div>
                    <div>
                        <div class="kck-stat__num">{{ ($stat['number'] ?? 0) . ($stat['suffix'] ?? '') }}</div>
                        <div class="kck-stat__label">{{ $stat['label'] ?? '' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @if(!empty($skills['bars']))
        <section class="kck-inner-section" style="padding-top: 10px;">
            <div class="kck-container kck-skill-split">
                <img class="kck-skill-split__img" src="{{ $skills['image'] ?? '' }}" alt="KCK technical proficiency" loading="lazy">
                <div>
                    <div class="kck-eyebrow">
                        <span>{{ $skills['eyebrow'] ?? 'Company Skill' }}</span>
                    </div>
                    <h2 class="kck-section-title">{{ $skills['title'] ?? '' }}</h2>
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

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
