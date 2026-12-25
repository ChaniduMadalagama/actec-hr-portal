@php
    $how = $site['how_it_works'] ?? [];
@endphp

@if(!empty($how['items']))
<section class="kck-process">
    <div class="kck-container">
        <div class="kck-center-head">
            <div class="kck-eyebrow">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                    <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                </svg>
                <span>{{ $how['eyebrow'] ?? 'How It Works' }}</span>
            </div>
            <h2 class="kck-section-title">{{ $how['title'] ?? 'Making cooling technology work reliably for you' }}</h2>
        </div>

        <div class="kck-process__grid">
            @foreach($how['items'] as $step)
                <article class="kck-process-card">
                    @if(!empty($step['step']))
                        <span class="kck-process-card__step">{{ $step['step'] }}</span>
                    @endif
                    <div class="kck-process-card__icon" aria-hidden="true">
                        <span class="material-symbols-outlined">{{ $step['icon'] ?? 'verified' }}</span>
                    </div>
                    <h3>{{ $step['title'] ?? '' }}</h3>
                    <p>{{ $step['description'] ?? '' }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
