<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fa">
    <title>@yield('title') | LogiFlow Dispatch</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dispatch/dashboard.css') }}">
    <script>
        if (!localStorage.getItem('api_token')) window.location.href = '/login';
    </script>
    @hasSection('admin-utilities')
        @include('dispatch.utility-styles')
    @endif
    @yield('styles')
</head>
<body>
<a class="skip" href="#main-content">Skip to content</a>
<aside class="sidebar">
    <a class="brand" href="/dashboard"><span class="brand-mark" aria-hidden="true">L</span><span>LogiFlow <small>Dispatch workspace</small></span></a>
    @include('dispatch.navigation')
</aside>
<dialog id="workspace-menu" aria-labelledby="workspace-menu-title">
    <div class="menu-heading"><strong id="workspace-menu-title">Workspace</strong><form method="dialog"><button class="button">Close</button></form></div>
    @include('dispatch.navigation')
</dialog>
<div class="workspace">
    <header class="topbar">
        <div class="breadcrumbs"><button id="open-menu" class="button" type="button" aria-haspopup="dialog">Menu</button><span>Dispatch</span><span aria-hidden="true">/</span><strong>@yield('title')</strong></div>
        <div class="account"><span id="dispatcherName">Dispatcher</span><button class="button" id="sign-out" type="button">Sign out</button></div>
    </header>
    <main id="main-content" tabindex="-1" class="main @hasSection('admin-utilities') admin-page @endif">
        @yield('content')
    </main>
</div>
<dialog id="dispatch-confirmation" class="workflow-dialog" aria-labelledby="dispatch-confirmation-title" aria-describedby="dispatch-confirmation-message">
    <div class="dialog-heading"><h2 id="dispatch-confirmation-title"></h2></div>
    <div class="dialog-body dialog-fields">
        <p id="dispatch-confirmation-message"></p>
        <ul id="dispatch-confirmation-items" class="dialog-conflicts" hidden></ul>
    </div>
    <form method="dialog" class="dialog-footer">
        <button class="button" value="back" autofocus>Back</button>
        <button class="button primary" value="confirm" id="dispatch-confirmation-action"></button>
    </form>
</dialog>
<script src="{{ asset('dispatch/shared.js') }}"></script>
@yield('scripts')
</body>
</html>
