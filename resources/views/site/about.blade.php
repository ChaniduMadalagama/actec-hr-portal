@extends('layouts.public')

@section('content')
    @include('site.partials.page-banner', [
        'site' => $site,
        'title' => $site['page_banners']['about'] ?? 'ABOUT US',
        'breadcrumbs' => [
            ['label' => 'Home', 'href' => url('/')],
            ['label' => 'Pages', 'href' => url('/about')],
            ['label' => 'About Us'],
        ],
    ])

    @include('site.partials.about-stats', [
        'site' => array_merge($site, [
            'about' => array_merge($site['about'] ?? [], [
                'cta_label' => 'Explore Our Services',
                'cta_href' => url('/services'),
            ]),
        ]),
    ])

    @include('site.partials.how-it-works', ['site' => $site])

    @include('site.partials.testimonials-blog', [
        'site' => array_merge($site, ['brands' => ['is_visible' => false]]),
    ])

    @include('site.partials.team-projects', [
        'site' => array_merge($site, ['projects' => ['is_visible' => false]]),
    ])

    @include('site.partials.cta-strip', ['site' => $site])
@endsection
