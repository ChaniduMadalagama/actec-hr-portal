<div class="page-heading">
    <div>
        <h1>{{ $heading }}</h1>
        <p>{{ $description }}</p>
    </div>
    @hasSection('header-actions')
        @yield('header-actions')
    @else
        <a class="button primary" href="/jobs/create">+ New dispatch</a>
    @endif
</div>
