@php
    $why = $site['why_choose'] ?? [];
    $packages = $site['packages'] ?? [];
@endphp

@if(($why['is_visible'] ?? true) && !empty($why['items']))
<section class="kck-why kck-textured">
    <div class="kck-container">
        <div class="kck-why__grid">
            <div>
                <img class="kck-why__photo" src="{{ $why['image'] ?? '/site/images/why-choose-tech.svg' }}" alt="KCK senior HVAC technician" loading="lazy">
            </div>
            <div>
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                    </svg>
                    <span>{{ $why['eyebrow'] ?? 'Why Choose Us' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $why['title'] ?? 'Engineered cooling for homes, offices & cold chains' }}</h2>
                @if(!empty($why['description']))
                    <p style="margin-top: 16px;">{{ $why['description'] }}</p>
                @endif

                <div class="kck-why__items">
                    @foreach($why['items'] as $feature)
                        <div class="kck-why__item">
                            <div class="kck-why__badge" aria-hidden="true">
                                <span class="material-symbols-outlined">{{ $feature['icon'] ?? 'verified' }}</span>
                            </div>
                            <div>
                                <h3>{{ $feature['title'] ?? '' }}</h3>
                                <p>{{ $feature['description'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif

@if(($packages['is_visible'] ?? true) && !empty($packages['items']))
<section id="packages" class="kck-packages">
    <div class="kck-container">
        <div class="kck-center-head">
            <div class="kck-eyebrow">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                    <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                </svg>
                <span>{{ $packages['eyebrow'] ?? 'Choose Package' }}</span>
            </div>
            <h2 class="kck-section-title">{{ $packages['title'] ?? 'Transparent maintenance & service plans' }}</h2>
        </div>

        <div class="kck-packages__grid">
            @foreach($packages['items'] as $plan)
                <article class="kck-plan {{ !empty($plan['featured']) ? 'kck-plan--featured' : '' }}">
                    @if(!empty($plan['featured']))
                        <span class="kck-plan__tag">Most Popular</span>
                    @endif
                    <h3>{{ $plan['name'] ?? '' }}</h3>
                    <div class="kck-plan__price">
                        <strong>{{ $plan['price'] ?? '' }}</strong>
                        @if(!empty($plan['unit']))
                            <span>/ {{ $plan['unit'] }}</span>
                        @endif
                    </div>
                    <ul class="kck-plan__list">
                        @foreach($plan['features'] ?? [] as $feat)
                            <li>
                                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                <span>{{ $feat }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a class="kck-btn {{ !empty($plan['featured']) ? 'kck-btn--orange' : 'kck-btn--navy' }}" href="{{ $plan['cta_href'] ?? '#estimate' }}">
                        <span>{{ $plan['cta_label'] ?? 'Get Started' }}</span>
                    </a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
