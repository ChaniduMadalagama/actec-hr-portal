@php
    $slides = $site['slides'] ?? [];
@endphp

<section id="top" class="kck-hero" aria-label="Featured highlights">
    @foreach($slides as $index => $slide)
        <div class="kck-hero__slide {{ $index === 0 ? 'is-active' : '' }}" data-hero-slide>
            <div class="kck-hero__bg" style="background-image: url('{{ $slide['image'] ?? '/site/images/hero-hvac.svg' }}');"></div>
            <div class="kck-hero__overlay"></div>
            <div class="kck-container">
                <div class="kck-hero__content">
                    @if(!empty($slide['video_label']))
                        <div class="kck-hero__badge-row">
                            <a href="{{ $slide['cta_href'] ?? '#estimate' }}" class="kck-hero__play" aria-label="{{ $slide['video_label'] }}">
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
                        <a class="kck-btn kck-btn--blue" href="{{ $slide['cta_href'] ?? '#estimate' }}">
                            <span>{{ $slide['cta_label'] ?? 'Appointment Now' }}</span>
                        </a>
                        @if(!empty($slide['secondary_label']))
                            <a class="kck-btn kck-btn--white" href="{{ $slide['secondary_href'] ?? '#services' }}">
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
