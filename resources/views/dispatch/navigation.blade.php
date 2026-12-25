<nav aria-label="Workspace navigation">
    @foreach ([
        'Operations' => ['dashboard' => ['Overview', 'dashboard'], 'jobs' => ['Jobs', 'assignment'], 'analytics' => ['Analytics', 'monitoring']],
        'Workforce' => ['technicians' => ['Technicians', 'engineering'], 'teams' => ['Teams', 'groups'], 'workshops' => ['Workshops', 'warehouse']],
        'Administration' => ['time-logs' => ['Time & audit', 'schedule'], 'leaves' => ['Leave requests', 'event_available'], 'team-access' => ['Team access', 'admin_panel_settings'], 'website-cms' => ['Website CMS', 'web'], 'settings' => ['Settings', 'settings']],
    ] as $group => $links)
        <div class="nav-group">
            <p>{{ $group }}</p>
            @foreach ($links as $path => [$label, $icon])
                <a href="/{{ $path }}" @if(request()->is($path) || ($path === 'jobs' && request()->is('jobs/*'))) aria-current="page" @endif>
                    <span class="symbol" aria-hidden="true">{{ $icon }}</span>{{ $label }}
                </a>
            @endforeach
        </div>
    @endforeach
</nav>
