@php
    $about = $site['about'] ?? [];
    $stats = $site['stats'] ?? [];
@endphp

<section id="about" class="kck-about">
    <div class="kck-container">
        <div class="kck-about__grid">
            <div class="kck-collage">
                <img class="kck-collage__main" src="{{ $about['image_main'] ?? '/site/images/about-ac-1.svg' }}" alt="{{ $about['title'] ?? 'KCK HVAC field engineering team' }}">
                @if(!empty($about['image_secondary']))
                    <img class="kck-collage__sub" src="{{ $about['image_secondary'] }}" alt="Precision AC diagnostics and manifold gauges">
                @endif
                <div class="kck-collage__badge">
                    <strong>{{ $about['badge_number'] ?? '500+' }}</strong>
                    <span>{{ $about['badge_label'] ?? 'Projects Done' }}</span>
                </div>
            </div>

            <div>
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                        <path d="M2 12a10 10 0 0 0 10 10v-4a6 6 0 0 1-6-6H2Z" fill="#ff6600"/>
                        <path d="M18 12a6 6 0 0 1-6 6v4a10 10 0 0 0 10-10h-4Z" fill="#151735"/>
                    </svg>
                    <span>{{ $about['eyebrow'] ?? 'About company' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $about['title'] ?? 'Sri Lanka’s trusted AC & commercial refrigeration specialists' }}</h2>
                <p class="kck-about__desc">{{ $about['description'] ?? '' }}</p>

                @if(!empty($about['quote']))
                    <blockquote class="kck-quote-box">
                        “{{ $about['quote'] }}”
                    </blockquote>
                @endif

                <div class="kck-about__footer">
                    <a class="kck-btn kck-btn--orange" href="{{ $about['cta_href'] ?? '#services' }}">
                        <span>{{ $about['cta_label'] ?? 'Explore Services' }}</span>
                    </a>
                    @if(!empty($about['leader_name']))
                        <div class="kck-leader">
                            <div class="kck-leader__avatar" aria-hidden="true">
                                {{ collect(explode(' ', $about['leader_name']))->map(fn($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
                            </div>
                            <div>
                                <strong>{{ $about['leader_name'] }}</strong>
                                <span>{{ $about['leader_role'] ?? 'Lead HVAC Engineer' }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@if(($stats['is_visible'] ?? true) && !empty($stats['items']))
<section class="kck-stats" aria-label="Company statistics">
    <div class="kck-container">
        <div class="kck-stats__grid">
            @foreach($stats['items'] as $stat)
                <div class="kck-stat">
                    <div class="kck-stat__icon" aria-hidden="true">
                        <span class="material-symbols-outlined">{{ $stat['icon'] ?? 'verified' }}</span>
                    </div>
                    <div>
                        <div class="kck-stat__num" data-counter-target="{{ $stat['number'] ?? 0 }}" data-counter-suffix="{{ $stat['suffix'] ?? '' }}">
                            {{ ($stat['number'] ?? 0) . ($stat['suffix'] ?? '') }}
                        </div>
                        <div class="kck-stat__label">{{ $stat['label'] ?? '' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
