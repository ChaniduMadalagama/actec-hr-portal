@php
    $bgImage = $image ?? ($site['page_banners']['default_image'] ?? '');
@endphp

<section class="kck-page-banner" aria-label="Page header">
    <div class="kck-page-banner__bg" style="background-image: url('{{ $bgImage }}');"></div>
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
