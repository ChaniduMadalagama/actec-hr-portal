@extends('layouts.public')

@section('content')
    <section class="kck-inner-section">
        <div class="kck-container">
            <div style="margin-bottom: 20px; font-family: var(--kck-font-display); font-size: 16px; color: var(--kck-muted);">
                <a href="{{ url('/') }}">Home</a> → <a href="{{ url('/projects') }}">Projects</a> → <strong style="color: var(--kck-orange);">{{ $project['title'] ?? 'Project Details' }}</strong>
            </div>

            <div class="kck-project-hero">
                <img class="kck-project-hero__img" src="{{ $project['image'] ?? '' }}" alt="{{ $project['title'] ?? 'Project photo' }}">

                <aside class="kck-project-meta-orange" aria-label="Project specifications">
                    <div class="kck-project-meta-row">
                        <small>Service Category</small>
                        <strong>{{ $project['category_label'] ?? 'HVAC Engineering' }}</strong>
                    </div>
                    <div class="kck-project-meta-row">
                        <small>Client / Facility</small>
                        <strong>{{ $project['client'] ?? 'Commercial Client' }}</strong>
                    </div>
                    <div class="kck-project-meta-row">
                        <small>Location</small>
                        <strong>{{ $project['location'] ?? 'Sri Lanka' }}</strong>
                    </div>
                    <div class="kck-project-meta-row">
                        <small>Completion Date</small>
                        <strong>{{ $project['date'] ?? '2026' }}</strong>
                    </div>
                    <div class="kck-project-meta-row">
                        <small>System Scope</small>
                        <strong>{{ $project['scope_value'] ?? 'Turnkey Cooling' }}</strong>
                    </div>
                </aside>
            </div>

            <h1 class="kck-section-title">{{ $project['title'] ?? '' }}</h1>
            @foreach((array)($project['description'] ?? [$project['summary'] ?? '']) as $para)
                <p class="kck-prose-p">{{ $para }}</p>
            @endforeach

            <div class="kck-challenge-split">
                <img src="{{ $project['secondary_image'] ?? $project['image'] ?? '' }}" alt="Engineering execution on site" loading="lazy">
                <div>
                    <h2 style="font-size: 32px; margin-bottom: 12px;">Challenge of Project</h2>
                    <p>{{ $project['challenge_text'] ?? '' }}</p>
                    @if(!empty($project['challenge_bullets']))
                        <ul class="kck-check-list">
                            @foreach($project['challenge_bullets'] as $item)
                                <li>
                                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <h2 style="font-size: 32px;">Benefits &amp; Measured Results</h2>
            <p class="kck-prose-p">{{ $project['benefit_text'] ?? '' }}</p>

            @if(!empty($project['benefit_bullets']))
                <div class="kck-benefit-grid">
                    @foreach($project['benefit_bullets'] as $benefit)
                        <div class="kck-benefit-card">
                            <span class="material-symbols-outlined" style="color: var(--kck-orange); margin-right: 6px;" aria-hidden="true">verified</span>
                            {{ $benefit }}
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
