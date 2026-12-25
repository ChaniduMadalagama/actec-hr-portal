@extends('layouts.public')

@section('content')
    @include('site.partials.hero', ['site' => $site])

    @if($site['about']['is_visible'] ?? true)
        @include('site.partials.about-stats', ['site' => $site])
    @endif

    @if($site['services']['is_visible'] ?? true)
        @include('site.partials.services', ['site' => $site])
    @endif

    @if($site['estimate']['is_visible'] ?? true)
        @include('site.partials.estimate', ['site' => $site])
    @endif

    @if(($site['team']['is_visible'] ?? true) || ($site['projects']['is_visible'] ?? true))
        @include('site.partials.team-projects', ['site' => $site])
    @endif

    @if(($site['why_choose']['is_visible'] ?? true) || ($site['packages']['is_visible'] ?? true))
        @include('site.partials.why-packages', ['site' => $site])
    @endif

    @if(($site['testimonials']['is_visible'] ?? true) || ($site['articles']['is_visible'] ?? true) || ($site['brands']['is_visible'] ?? true))
        @include('site.partials.testimonials-blog', ['site' => $site])
    @endif
@endsection
