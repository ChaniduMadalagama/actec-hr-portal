@php
    $testimonials = $site['testimonials'] ?? [];
    $articles = $site['articles'] ?? [];
    $brands = $site['brands'] ?? [];
@endphp

@if(($testimonials['is_visible'] ?? true) && !empty($testimonials['items']))
<section class="kck-testimonials">
    <div class="kck-container">
        <div class="kck-testimonials__grid">
            <div>
                <img class="kck-testimonials__photo" src="{{ $testimonials['image'] ?? '/site/images/why-choose-tech.svg' }}" alt="HVAC technician inspecting refrigerant pressure" loading="lazy">
            </div>
            <div>
                <div class="kck-eyebrow kck-eyebrow--light">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="#ff6600" stroke-width="3"/>
                        <path d="M12 3a9 9 0 0 1 9 9" stroke="#2371ff" stroke-width="3"/>
                    </svg>
                    <span>{{ $testimonials['eyebrow'] ?? 'Testimonials' }}</span>
                </div>
                <h2 class="kck-section-title kck-section-title--light">{{ $testimonials['title'] ?? 'What our clients say about KCK service' }}</h2>

                @foreach($testimonials['items'] as $idx => $review)
                    <div class="kck-review-slide {{ $idx === 0 ? 'is-active' : '' }}" data-review-slide>
                        <blockquote class="kck-review__quote">
                            “{{ $review['quote'] ?? '' }}”
                        </blockquote>
                        <div class="kck-review__author">
                            <strong>{{ $review['author'] ?? '' }}</strong>
                            <span>{{ $review['role'] ?? '' }}</span>
                        </div>
                    </div>
                @endforeach

                @if(count($testimonials['items']) > 1)
                    <div class="kck-review__nav">
                        <button type="button" id="kckReviewPrev" class="kck-circle-btn" aria-label="Previous testimonial">
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                        </button>
                        <button type="button" id="kckReviewNext" class="kck-circle-btn" aria-label="Next testimonial">
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endif

@if(($articles['is_visible'] ?? true) && !empty($articles['items']))
<section class="kck-articles">
    <div class="kck-container">
        <div class="kck-center-head">
            <div class="kck-eyebrow">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                    <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                </svg>
                <span>{{ $articles['eyebrow'] ?? 'Service Guides' }}</span>
            </div>
            <h2 class="kck-section-title">{{ $articles['title'] ?? 'Cooling tips & maintenance insights' }}</h2>
        </div>

        <div class="kck-articles__grid">
            @foreach($articles['items'] as $post)
                <article class="kck-article">
                    <div class="kck-article__media">
                        <img src="{{ $post['image'] ?? '/site/images/service-ac.svg' }}" alt="{{ $post['title'] ?? '' }}" loading="lazy">
                        <div class="kck-article__date">
                            <strong>{{ $post['date_day'] ?? '15' }}</strong>
                            <span>{{ $post['date_month'] ?? 'Dec' }}</span>
                        </div>
                    </div>
                    <div class="kck-article__body">
                        <div class="kck-article__meta">
                            {{ $post['category'] ?? 'HVAC Care' }} · {{ $post['author'] ?? 'KCK Engineering' }}
                        </div>
                        <h3>{{ $post['title'] ?? '' }}</h3>
                        <p>{{ $post['excerpt'] ?? '' }}</p>
                        <div>
                            <a class="kck-btn kck-btn--orange kck-btn--rect" href="#estimate">Request Consultation</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@if(($brands['is_visible'] ?? true) && !empty($brands['items']))
<section class="kck-brands" aria-label="Supported air conditioning and refrigeration brands">
    <div class="kck-container">
        <div class="kck-brands__row">
            @foreach($brands['items'] as $brandName)
                <span class="kck-brand-chip">{{ $brandName }}</span>
            @endforeach
        </div>
    </div>
</section>
@endif
