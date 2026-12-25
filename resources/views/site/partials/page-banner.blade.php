@php
    $bgImage = $image ?? ($site['page_banners']['default_image'] ?? '/site/images/hero-hvac.svg');
@endphp

@if(!empty($bgImage))
    @push('preload')
        <link rel="preload" as="image" href="{{ $bgImage }}" fetchpriority="high">
    @endpush
@endif

<section class="kck-page-banner" aria-label="Page header">
    <img
        class="kck-page-banner__bg-img"
        src="{{ $bgImage }}"
        alt=""
        aria-hidden="true"
        width="1600"
        height="480"
        fetchpriority="high"
        loading="eager"
        decoding="sync"
    >
    <div class="kck-page-banner__overlay"></div>
    <div class="kck-page-banner__inner">
        <h1 class="kck-page-banner__title">{{ $title ?? 'KCK SERVICES' }}</h1>
    </div>

    @if(!empty($breadcrumbs))
        <nav class="kck-breadcrumb" aria-label="Breadcrumb">
            <ol class="kck-breadcrumb__list">
                <li aria-hidden="true">
                    <span class="material-symbols-outlined" style="font-size: 18px;">location_on</span>
                </li>
                @foreach($breadcrumbs as $crumb)
                    @php
                        $label = is_array($crumb) ? ($crumb['label'] ?? '') : $crumb;
                        $href = is_array($crumb) ? ($crumb['href'] ?? null) : null;
                    @endphp
                    <li>
                        @if($href && !$loop->last)
                            <a href="{{ $href }}">{{ $label }}</a>
                        @else
                            <span aria-current="{{ $loop->last ? 'page' : 'false' }}">{{ $label }}</span>
                        @endif
                    </li>
                    @if(!$loop->last)
                        <li aria-hidden="true">
                            <span class="material-symbols-outlined" style="font-size: 16px;">arrow_forward</span>
                        </li>
                    @endif
                @endforeach
            </ol>
        </nav>
    @endif
</section>
