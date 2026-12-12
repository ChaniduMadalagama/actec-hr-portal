@extends('layouts.dispatch')

@section('title', 'Analytics')
@section('admin-utilities', '1')

@section('header-actions')
<a class="button primary" href="/jobs/create">+ New dispatch</a>
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Analytics', 'description' => 'Review completed sessions and compare technician duty hours.'])
<div class="message" id="load-error" hidden><span role="status">Could not load technician sessions.</span> <button class="button" type="button" onclick="loadAnalyticsData()">Retry</button></div>

<div class="panel toolbar mb-4">@include('dispatch.search', ['label' => 'Search technician activity', 'placeholder' => 'Name or email…'])</div>
<dl class="metrics panel metrics-three" aria-label="Summary">
    <div><dt>Total duty hours</dt><dd id="statTotalHours">–</dd></div>
    <div><dt>Average session</dt><dd id="statAvgDuration">–</dd></div>
    <div><dt>Completed sessions</dt><dd id="statTotalSessions">–</dd></div>
</dl>

<div class="analytics-layout">
    <!-- Sessions Table -->
    <div class="panel rounded-lg overflow-hidden flex flex-col">
        <div class="section-heading">
            <h2 class="text-headline-md text-on-surface text-lg">Technician sessions</h2>
        </div>
        <div class="table-scroll admin-table-scroll" tabindex="0" role="region" aria-label="Table results">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Technician</th>
                        <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Shift Date</th>
                        <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Clock In</th>
                        <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Clock Out</th>
                        <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant text-right">Duration</th>
                    </tr>
                </thead>
                <tbody id="analyticsTableBody" class="divide-y divide-outline-variant">
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-outline">Loading shift logs…</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Productivity / Headcount stats -->
    <div class="panel rounded-lg p-6 flex flex-col">
        <h3 class="text-headline-sm text-on-surface mb-6 flex items-center gap-2 font-semibold">
            <span aria-hidden="true" class="material-symbols-outlined text-secondary">analytics</span>
            Hours by technician
        </h3>
        <div id="techLeaderboard" class="space-y-6">
            <p class="text-sm text-outline text-center py-4">Loading stats…</p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let allLogs = [];

    async function loadAnalyticsData() {
        const error = document.getElementById('load-error');
        error.hidden = true;
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/logs/time-tracking', {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json'
                }
            });
            if (!response.ok) throw new Error("List request failed");
            const logs = await response.json();
            if (response.ok) {
                allLogs = logs;
                renderAnalytics();
            }
        } catch (err) {
            console.error('Error loading analytics logs:', err);
            error.hidden = false;
            document.getElementById('analyticsTableBody').innerHTML = Dispatch.rowMessage(5, 'Data unavailable.');
        }
    }

    function renderAnalytics() {
        const tbody = document.getElementById('analyticsTableBody');
        const searchVal = document.getElementById('globalSearchInput').value.toLowerCase();

        // Filter logs based on global search value
        let filtered = allLogs;
        if (searchVal) {
            filtered = allLogs.filter(log => {
                const name = log.technician ? log.technician.name.toLowerCase() : '';
                const email = log.technician ? log.technician.email.toLowerCase() : '';
                return name.includes(searchVal) || email.includes(searchVal);
            });
        }

        // Metrics aggregation
        const completedSessions = filtered.filter(l => l.checkOutTime !== null);
        const totalSessionsCount = completedSessions.length;

        let sumHours = 0;
        const techHours = {}; // map of techId => { name, totalHours }

        completedSessions.forEach(log => {
            const hrs = log.totalHours !== null ? parseFloat(log.totalHours) : 0;
            sumHours += hrs;

            if (log.technician) {
                const t = log.technician;
                if (!techHours[t.id]) {
                    techHours[t.id] = { name: t.name, totalHours: 0 };
                }
                techHours[t.id].totalHours += hrs;
            }
        });

        const avgDuration = totalSessionsCount > 0 ? (sumHours / totalSessionsCount).toFixed(1) : '0.0';

        document.getElementById('statTotalHours').innerText = sumHours.toFixed(1);
        document.getElementById('statAvgDuration').innerText = `${avgDuration} hrs`;
        document.getElementById('statTotalSessions').innerText = totalSessionsCount;

        // Render Table Body
        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-6 py-8 text-center text-outline">No working shift logs found.</td></tr>`;
            document.getElementById('techLeaderboard').innerHTML = `<p class="text-sm text-outline text-center py-4">No hours logged.</p>`;
            return;
        }

        tbody.innerHTML = filtered.map(log => {
            const techName = log.technician ? log.technician.name : 'Unknown';
            const logDate = log.checkInTime ? new Date(log.checkInTime).toLocaleDateString() : 'N/A';
            const checkIn = log.checkInTime ? new Date(log.checkInTime).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'N/A';
            const checkOut = log.checkOutTime ? new Date(log.checkOutTime).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'Active';
            const hoursDisplay = log.totalHours !== null ? `${log.totalHours} hrs` : 'Active';
            const initials = techName.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();

            return `
                <tr class="hover:bg-white/[0.02] transition-colors group">
                    <td class="px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-surface-container-low flex items-center justify-center border border-outline-variant font-bold text-primary group-hover:scale-105 transition-transform">
                                ${initials}
                            </div>
                            <span class="font-semibold text-on-surface text-body-md">${escapeHtml(techName)}</span>
                        </div>
                    </td>
                    <td class="px-6 py-5 text-body-sm text-on-surface-variant">${logDate}</td>
                    <td class="px-6 py-5 text-body-sm text-outline">${checkIn}</td>
                    <td class="px-6 py-5 text-body-sm text-outline">${checkOut}</td>
                    <td class="px-6 py-5 font-bold text-right text-on-surface">${hoursDisplay}</td>
                </tr>
            `;
        }).join('');

        // Render Leaderboard / worked duration bars
        const techList = Object.values(techHours).sort((a, b) => b.totalHours - a.totalHours);
        const maxHours = techList.length > 0 ? Math.max(...techList.map(t => t.totalHours), 1) : 1;

        if (techList.length === 0) {
            document.getElementById('techLeaderboard').innerHTML = `<p class="text-sm text-outline text-center py-4">No hours logged.</p>`;
            return;
        }

        document.getElementById('techLeaderboard').innerHTML = techList.map(t => {
            const percentage = Math.min((t.totalHours / maxHours) * 100, 100);
            return `
                <div class="space-y-2">
                    <div class="flex justify-between items-center text-body-sm">
                        <span class="font-semibold text-on-surface">${escapeHtml(t.name)}</span>
                        <span class="font-bold text-secondary">${t.totalHours.toFixed(1)} hrs</span>
                    </div>
                    <div class="w-full bg-surface-container-low h-2 rounded-md overflow-hidden">
                        <div class="bg-secondary h-full rounded-md duration-500" style="width: ${percentage}%"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // Search filter for table via global search input
    document.getElementById('globalSearchInput').addEventListener('input', renderAnalytics);

    // Initial load
    loadAnalyticsData();
</script>
@endsection
