@php
    $testimonials = $site['testimonials'] ?? [];
    $brands = $site['brands'] ?? [];
@endphp

@if(($testimonials['is_visible'] ?? true) && !empty($testimonials['items']))
<section class="kck-testimonials">
    <div class="kck-container">
        <div class="kck-testimonials__grid">
            <div>
                <img class="kck-testimonials__photo" src="{{ $testimonials['image'] ?? '' }}" alt="HVAC technician inspecting refrigerant pressure" loading="lazy">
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
