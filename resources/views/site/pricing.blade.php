@extends('layouts.public')

@section('content')
    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['pricing'] ?? 'PRICING PLAN',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Pages', 'href' => url('/about')],
            ['label' => 'Pricing Plan'],
        ],
    ])

    @include('site.partials.why-packages', [
        'site' => array_merge($site, ['why_choose' => ['is_visible' => false]]),
    ])

    @include('site.partials.team-projects', [
        'site' => array_merge($site, ['projects' => ['is_visible' => false]]),
    ])

    @include('site.partials.testimonials-blog', [
        'site' => array_merge($site, ['testimonials' => ['is_visible' => false]]),
    ])

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
