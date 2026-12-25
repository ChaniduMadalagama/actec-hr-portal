@extends('layouts.dispatch')

@section('title', 'Analytics')

@section('header-actions')
<a class="button primary" href="/jobs/create">+ New dispatch</a>
@endsection

@section('content')
@include('dispatch.heading', [
    'heading' => 'Analytics',
    'description' => 'Compare technician duty hours, regular vs. overtime breakdown, and shift sessions.',
])
<div class="message" id="load-error" hidden>
    <span role="status">Could not load technician sessions.</span>
    <button class="button" type="button" onclick="loadAnalyticsData()">Retry</button>
</div>

<dl class="metrics panel" aria-label="Analytics summary">
    <div>
        <dt>Total duty hours</dt>
        <dd id="statTotalHours">–</dd>
        <span class="metric-sub">Completed shifts</span>
    </div>
    <div>
        <dt>Credited overtime</dt>
        <dd id="statTotalOt" class="metric-accent">–</dd>
        <span class="metric-sub">Included in duty hours</span>
    </div>
    <div>
        <dt>Average session</dt>
        <dd id="statAvgDuration">–</dd>
        <span class="metric-sub">Per completed shift</span>
    </div>
    <div>
        <dt>Completed sessions</dt>
        <dd id="statTotalSessions">–</dd>
        <span class="metric-sub" id="statActiveSessions">–</span>
    </div>
</dl>

<div class="panel" style="margin-bottom: 16px;">
    <div class="toolbar">
        @include('dispatch.search', ['label' => 'Search technician activity', 'placeholder' => 'Name or email…'])
    </div>
</div>

<div class="two-col-grid" style="grid-template-columns: minmax(0, 1.75fr) minmax(280px, 1fr);">
    <section class="panel" aria-labelledby="sessions-heading">
        <div class="panel-heading">
            <div>
                <h2 id="sessions-heading">Technician sessions</h2>
                <p>Shift start and end times in Sri Lanka time</p>
            </div>
        </div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Technician sessions table">
            <table style="min-width: 640px;">
                <thead>
                    <tr>
                        <th scope="col">Technician</th>
                        <th scope="col">Shift date</th>
                        <th scope="col">Start – End</th>
                        <th scope="col" class="num-col">Duration</th>
                        <th scope="col" class="num-col">Credited OT</th>
                    </tr>
                </thead>
                <tbody id="analyticsTableBody">
                    <tr>
                        <td colspan="5" class="table-message">Loading shift logs…</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="leaderboard-heading">
        <div class="panel-heading">
            <div>
                <h2 id="leaderboard-heading">Hours by technician</h2>
                <p>Regular hours (blue) vs. credited OT (amber)</p>
            </div>
        </div>
        <ul id="techLeaderboard" class="ot-cap-list">
            <li class="panel-empty">Loading stats…</li>
        </ul>
    </section>
</div>
@endsection

@section('scripts')
<script>
    let allLogs = [];

    const displayDateFormat = new Intl.DateTimeFormat(undefined, {
        timeZone: 'Asia/Colombo', month: 'short', day: 'numeric', year: 'numeric',
    });
    const workTimeFormat = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Colombo', hour: '2-digit', minute: '2-digit', hour12: false,
    });

    function initials(name) {
        const parts = String(name || 'T').trim().split(/\s+/);
        return parts.length >= 2
            ? (parts[0][0] + parts[1][0]).toUpperCase()
            : parts[0].substring(0, 2).toUpperCase();
    }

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
            if (!response.ok) throw new Error('List request failed');
            allLogs = await response.json();
            renderAnalytics();
        } catch (err) {
            console.error('Error loading analytics logs:', err);
            error.hidden = false;
            document.getElementById('analyticsTableBody').innerHTML = Dispatch.rowMessage(5, 'Data unavailable.');
        }
    }

    function renderAnalytics() {
        const tbody = document.getElementById('analyticsTableBody');
        const searchVal = document.getElementById('globalSearchInput').value.toLowerCase();

        let filtered = allLogs;
        if (searchVal) {
            filtered = allLogs.filter(log => {
                const name = log.technician ? log.technician.name.toLowerCase() : '';
                const email = log.technician ? log.technician.email.toLowerCase() : '';
                return name.includes(searchVal) || email.includes(searchVal);
            });
        }

        const completedSessions = filtered.filter(l => l.checkOutTime !== null);
        const activeCount = filtered.length - completedSessions.length;

        let sumHours = 0;
        let sumOt = 0;
        const techHours = {};

        completedSessions.forEach(log => {
            const hrs = log.totalHours !== null ? parseFloat(log.totalHours) : 0;
            const ot = log.otHours !== null ? parseFloat(log.otHours) : 0;
            const reg = log.regularHours !== null ? parseFloat(log.regularHours) : Math.max(0, hrs - ot);
            sumHours += hrs;
            sumOt += ot;

            if (log.technician) {
                const t = log.technician;
                if (!techHours[t.id]) {
                    techHours[t.id] = { name: t.name, totalHours: 0, regularHours: 0, otHours: 0 };
                }
                techHours[t.id].totalHours += hrs;
                techHours[t.id].regularHours += reg;
                techHours[t.id].otHours += ot;
            }
        });

        const avgDuration = completedSessions.length > 0 ? (sumHours / completedSessions.length).toFixed(1) : '0.0';
        document.getElementById('statTotalHours').textContent = `${sumHours.toFixed(1)} hrs`;
        document.getElementById('statTotalOt').textContent = `${sumOt.toFixed(1)} hrs`;
        document.getElementById('statAvgDuration').textContent = `${avgDuration} hrs`;
        document.getElementById('statTotalSessions').textContent = completedSessions.length;
        document.getElementById('statActiveSessions').textContent = `${activeCount} active now`;

        if (filtered.length === 0) {
            tbody.innerHTML = Dispatch.rowMessage(5, 'No working shift logs found.');
            document.getElementById('techLeaderboard').innerHTML = '<li class="panel-empty">No hours logged.</li>';
            return;
        }

        tbody.innerHTML = filtered.map(log => {
            const techName = log.technician ? log.technician.name : 'Unknown';
            const checkInDate = log.checkInTime ? new Date(log.checkInTime) : null;
            const checkOutDate = log.checkOutTime ? new Date(log.checkOutTime) : null;
            const logDate = checkInDate ? displayDateFormat.format(checkInDate) : 'N/A';
            const checkIn = checkInDate ? workTimeFormat.format(checkInDate) : 'N/A';
            const checkOut = checkOutDate ? workTimeFormat.format(checkOutDate) : null;

            const shiftRange = checkOut
                ? `${Dispatch.escape(checkIn)} – ${Dispatch.escape(checkOut)}`
                : `${Dispatch.escape(checkIn)} – <span style="color: var(--accent); font-weight: 600;">Active</span>`;

            const durationCell = log.totalHours !== null
                ? `<strong>${Number(log.totalHours).toFixed(2)} hrs</strong>`
                : '<span class="pill pill-accent">On shift</span>';

            const otVal = log.otHours !== null ? parseFloat(log.otHours) : 0;
            const otCell = log.checkOutTime
                ? (otVal > 0 ? `<span class="pill pill-warning">+${otVal.toFixed(2)} hrs OT</span>` : '<span class="pill pill-neutral">0.00 hrs</span>')
                : '<span class="pill pill-neutral">Pending</span>';

            return `
                <tr>
                    <td>
                        <div class="tech-cell">
                            <div class="avatar-badge" aria-hidden="true">${Dispatch.escape(initials(techName))}</div>
                            <div class="tech-meta">
                                <strong>${Dispatch.escape(techName)}</strong>
                                <span class="secondary">#JOB-${Dispatch.escape(String(log.jobId))}</span>
                            </div>
                        </div>
                    </td>
                    <td class="nowrap">${Dispatch.escape(logDate)}</td>
                    <td class="nowrap">${shiftRange}</td>
                    <td class="num-col">${durationCell}</td>
                    <td class="num-col">${otCell}</td>
                </tr>
            `;
        }).join('');

        const techList = Object.values(techHours).sort((a, b) => b.totalHours - a.totalHours);
        const maxHours = techList.length > 0 ? Math.max(...techList.map(t => t.totalHours), 1) : 1;

        if (techList.length === 0) {
            document.getElementById('techLeaderboard').innerHTML = '<li class="panel-empty">No completed hours logged yet.</li>';
            return;
        }

        document.getElementById('techLeaderboard').innerHTML = techList.map(t => {
            const regPct = Math.min((t.regularHours / maxHours) * 100, 100);
            const otPct = Math.min((t.otHours / maxHours) * 100, 100 - regPct);
            return `
                <li class="ot-cap-row">
                    <div class="ot-cap-head">
                        <strong>${Dispatch.escape(t.name)}</strong>
                        <span class="nowrap" style="font-weight: 600;">${t.totalHours.toFixed(1)} hrs</span>
                    </div>
                    <div class="ot-cap-track" style="display: flex;" aria-hidden="true">
                        <span style="width: ${regPct}%; background: var(--accent);"></span>
                        <span style="width: ${otPct}%; background: #d97706;"></span>
                    </div>
                    <span class="secondary">${t.regularHours.toFixed(1)}h regular · ${t.otHours.toFixed(1)}h OT</span>
                </li>
            `;
        }).join('');
    }

    document.getElementById('globalSearchInput').addEventListener('input', renderAnalytics);
    loadAnalyticsData();
</script>
@endsection
