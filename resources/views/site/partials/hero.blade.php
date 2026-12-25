@php
    $slides = $site['slides'] ?? [];
    $lcpImage = $slides[0]['image'] ?? '/site/images/hero-hvac.svg';
@endphp

@if(!empty($lcpImage))
    @push('preload')
        <link rel="preload" as="image" href="{{ $lcpImage }}" fetchpriority="high">
    @endpush
@endif

<section id="top" class="kck-hero" aria-label="Featured highlights">
    @foreach($slides as $index => $slide)
        @php $img = $slide['image'] ?? '/site/images/hero-hvac.svg'; @endphp
        <div class="kck-hero__slide {{ $index === 0 ? 'is-active' : '' }}" data-hero-slide>
            <img
                class="kck-hero__bg-img"
                src="{{ $img }}"
                alt=""
                aria-hidden="true"
                width="1600"
                height="900"
                @if($index === 0)
                    fetchpriority="high"
                    loading="eager"
                    decoding="sync"
                @else
                    loading="lazy"
                    decoding="async"
                @endif
            >
            <div class="kck-hero__overlay"></div>
            <div class="kck-container">
                <div class="kck-hero__content">
                    @if(!empty($slide['video_label']))
                        <div class="kck-hero__badge-row">
                            <a href="{{ url($slide['cta_href'] ?? '/contact') }}" class="kck-hero__play" aria-label="{{ $slide['video_label'] }}">
                                <span class="material-symbols-outlined" style="font-size: 30px;" aria-hidden="true">ac_unit</span>
                            </a>
                            <span class="kck-hero__badge-label">{{ $slide['video_label'] }}</span>
                        </div>
                    @endif
                    <h1 class="kck-hero__title">{{ $slide['headline'] ?? 'PROVIDE QUALITY AC & REFRIGERATION SERVICE' }}</h1>
                    @if(!empty($slide['subheadline']))
                        <p class="kck-hero__subtitle">{{ $slide['subheadline'] }}</p>
                    @endif
                    <div class="kck-hero__actions">
                        <a class="kck-btn kck-btn--blue" href="{{ url($slide['cta_href'] ?? '/contact') }}">
                            <span>{{ $slide['cta_label'] ?? 'Appointment Now' }}</span>
                        </a>
                        @if(!empty($slide['secondary_label']))
                            <a class="kck-btn kck-btn--white" href="{{ url($slide['secondary_href'] ?? '/services') }}">
                                <span>{{ $slide['secondary_label'] }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @if(count($slides) > 1)
        <div class="kck-hero__controls" aria-label="Slide controls">
            <button type="button" id="kckHeroPrev" class="kck-circle-btn" aria-label="Previous slide">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </button>
            <button type="button" id="kckHeroNext" class="kck-circle-btn" aria-label="Next slide">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>
        </div>
    @endif
</section>
