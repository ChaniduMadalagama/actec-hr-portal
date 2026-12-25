@php
    $services = $site['services'] ?? [];
    $items = $services['items'] ?? [];
    $first = $items[0] ?? [];
@endphp

@if(!empty($items))
<section id="services" class="kck-services kck-textured">
    <div class="kck-container">
        <div class="kck-section-head">
            <div>
                <div class="kck-eyebrow">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-10 10h4a6 6 0 0 1 6-6V2Z" fill="#ff6600"/>
                        <path d="M12 2v4a6 6 0 0 1 6 6h4A10 10 0 0 0 12 2Z" fill="#2371ff"/>
                        <path d="M2 12a10 10 0 0 0 10 10v-4a6 6 0 0 1-6-6H2Z" fill="#ff6600"/>
                        <path d="M18 12a6 6 0 0 1-6 6v4a10 10 0 0 0 10-10h-4Z" fill="#151735"/>
                    </svg>
                    <span>{{ $services['eyebrow'] ?? 'Featured Services' }}</span>
                </div>
                <h2 class="kck-section-title">{{ $services['title'] ?? 'Popular cooling & repair services' }}</h2>
            </div>
            <a class="kck-btn kck-btn--orange" href="{{ $services['cta_href'] ?? '#estimate' }}">
                <span>{{ $services['cta_label'] ?? 'Request Estimate' }}</span>
            </a>
        </div>

        <div class="kck-services__layout">
            <div class="kck-service-tabs" role="tablist" aria-label="Service categories">
                @foreach($items as $idx => $item)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                        class="kck-service-tab {{ $idx === 0 ? 'is-active' : '' }}"
                        data-service-tab
                        data-title="{{ $item['title'] ?? '' }}"
                        data-summary="{{ $item['summary'] ?? '' }}"
                        data-image="{{ $item['image'] ?? '/site/images/service-ac.svg' }}"
                        data-bullets='@json($item['bullets'] ?? [])'
                        data-cta-label="{{ $item['cta_label'] ?? 'Book This Service' }}"
                        data-cta-href="{{ $item['cta_href'] ?? '#estimate' }}"
                    >
                        <span class="kck-service-tab__icon" aria-hidden="true">
                            <span class="material-symbols-outlined">{{ $item['icon'] ?? 'ac_unit' }}</span>
                        </span>
                        <div>
                            <h3>{{ $item['short_title'] ?? $item['title'] ?? 'Service' }}</h3>
                            <span class="kck-service-tab__hint">Click to view scope</span>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="kck-service-detail" role="tabpanel">
                <img
                    id="kckServiceImg"
                    class="kck-service-detail__img"
                    src="{{ $first['image'] ?? '/site/images/service-ac.svg' }}"
                    alt="{{ $first['title'] ?? 'HVAC Service' }}"
                >
                <div class="kck-service-detail__card">
                    <h3 id="kckServiceTitle">{{ $first['title'] ?? '' }}</h3>
                    <p id="kckServiceSummary">{{ $first['summary'] ?? '' }}</p>
                    <ul id="kckServiceBullets" class="kck-service-detail__bullets">
                        @foreach($first['bullets'] ?? [] as $bullet)
                            <li>
                                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                <span>{{ $bullet }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a id="kckServiceCta" class="kck-link-arrow" href="{{ $first['cta_href'] ?? '#estimate' }}">
                        {{ $first['cta_label'] ?? 'Book This Service' }} →
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
