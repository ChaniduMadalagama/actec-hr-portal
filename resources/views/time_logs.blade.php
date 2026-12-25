@extends('layouts.dispatch')

@section('title', 'Time & audit')

@section('header-actions')
<a class="button primary" href="/jobs/create">+ New dispatch</a>
@endsection

@section('content')
@include('dispatch.heading', [
    'heading' => 'Time & audit',
    'description' => 'Track shift start and end times, regular vs. overtime hours, and logs flagged for review.',
])
<div class="message" id="load-error" hidden>
    <span role="status">Could not load time logs.</span>
    <button class="button" type="button" onclick="loadLogs()">Retry</button>
</div>

<dl class="metrics panel" aria-label="Time and overtime summary">
    <div>
        <dt>Worked hours</dt>
        <dd id="totalHoursText">–</dd>
        <span class="metric-sub">All recorded shifts</span>
    </div>
    <div>
        <dt>Credited overtime</dt>
        <dd id="totalOtHoursText" class="metric-accent">–</dd>
        <span class="metric-sub">40h/wk cap · Mon–Sun (SL)</span>
    </div>
    <div>
        <dt>Flagged logs</dt>
        <dd id="tamperCountText">–</dd>
        <span class="metric-sub">Location or device mismatch</span>
    </div>
    <div>
        <dt>Compliance</dt>
        <dd id="complianceText">–</dd>
        <div class="bar-track" aria-hidden="true" style="margin-top: 6px;">
            <span id="complianceBar" style="color: var(--accent);"></span>
        </div>
    </div>
</dl>

<div class="panel" style="margin-bottom: 16px;">
    <div class="panel-heading">
        <div>
            <h2>Audit log</h2>
            <p>Weekend and Sri Lanka Poya work qualifies as overtime. Worked hours are recorded in full.</p>
        </div>
        <button class="button" type="button" onclick="exportReport()">Export CSV</button>
    </div>
    <div class="toolbar" style="border-top: 1px solid var(--line);">
        @include('dispatch.search', ['label' => 'Search logs', 'placeholder' => 'Technician, job ID or address…'])
        <label class="field select">Date
            <input id="filterDate" name="date" type="date" onchange="applyFilters()">
        </label>
        <label class="field select">Technician
            <select id="filterTech" name="technician" onchange="applyFilters()">
                <option value="all">All technicians</option>
            </select>
        </label>
        <button class="button" type="button" onclick="resetFilters()" style="align-self: end;">Reset</button>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Time logs table">
        <table style="min-width: 900px;">
            <thead>
                <tr>
                    <th scope="col">Technician</th>
                    <th scope="col">Job &amp; site</th>
                    <th scope="col">Shift time (SL)</th>
                    <th scope="col" class="num-col">Worked / regular</th>
                    <th scope="col" class="num-col">Credited OT</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="num-col">Actions</th>
                </tr>
            </thead>
            <tbody id="logsTableBody">
                <tr>
                    <td colspan="7" class="table-message">Loading time logs…</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span id="showingLogsText" role="status">Loading logs…</span>
        <span class="secondary" id="overtimeStatus" role="status"></span>
    </div>
</div>

<div class="two-col-grid">
    <section class="panel" aria-labelledby="ot-by-tech-heading">
        <div class="panel-heading">
            <div>
                <h2 id="ot-by-tech-heading">Overtime by technician</h2>
                <p>Credited OT against the 40 hr weekly allowance</p>
            </div>
        </div>
        <ul id="individualOtList" class="ot-cap-list">
            <li class="panel-empty">No overtime recorded in this view.</li>
        </ul>
    </section>

    <section class="panel" aria-labelledby="manual-review-heading">
        <div class="panel-heading">
            <div>
                <h2 id="manual-review-heading">Flagged for review</h2>
                <p>Click an item to locate the log or close a missed checkout</p>
            </div>
        </div>
        <ul id="manualReviewList" class="review-list">
            <li class="panel-empty">No logs needing review.</li>
        </ul>
    </section>
</div>

<dialog id="overtimeDialog" class="workflow-dialog" aria-labelledby="overtimeTitle" aria-describedby="overtimeContext">
    <div class="dialog-heading">
        <div>
            <h2 id="overtimeTitle">Adjust overtime</h2>
            <p class="secondary" id="overtimeContext"></p>
        </div>
        @include('dispatch.dialog-close')
    </div>
    <form id="overtimeForm" class="dialog-form">
        <div class="dialog-body dialog-fields">
            <label class="field">Credited overtime hours
                <input id="overtimeHours" name="ot_hours" type="number" min="0" step="0.01" required aria-describedby="overtime-help">
            </label>
            <p class="secondary" id="overtime-help">Enter 0 to remove credited overtime. Worked hours are preserved and the weekly cap still applies.</p>
            <p id="overtimeError" class="message" role="alert" hidden></p>
        </div>
        <div class="dialog-footer">
            <button class="button" type="button" id="cancelOvertime">Back</button>
            <button class="button primary" type="submit" id="saveOvertime">Save overtime</button>
        </div>
    </form>
</dialog>

<dialog id="close-missed-checkout" class="workflow-dialog" aria-labelledby="missed-checkout-title" aria-describedby="missed-checkout-context">
    <div class="dialog-heading">
        <div>
            <h2 id="missed-checkout-title">Close missed checkout</h2>
            <p id="missed-checkout-context" class="secondary"></p>
        </div>
        @include('dispatch.dialog-close')
    </div>
    <form class="dialog-form" id="missed-checkout-form">
        <div class="dialog-body dialog-fields">
            <p class="secondary">Times are shown in Sri Lanka time.</p>
            <div class="dialog-fields dialog-pair">
                <label class="field">Check-in<input type="datetime-local" name="check_in" step="1"></label>
                <label class="field">Checkout<input type="datetime-local" name="check_out" required></label>
            </div>
            <label class="field">Correction reason<textarea name="reason" required maxlength="500"></textarea></label>
            <p class="message" role="alert" id="missed-checkout-error" hidden></p>
        </div>
        <div class="dialog-footer">
            <button class="button" id="cancel-missed-checkout" type="button">Back</button>
            <button class="button primary" type="submit">Close time log</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script>
    let allLogs = [];
    let allTechs = [];
    let visibleLogs = [];

    const workDateFormat = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Colombo', year: 'numeric', month: '2-digit', day: '2-digit',
    });
    const displayDateFormat = new Intl.DateTimeFormat(undefined, {
        timeZone: 'Asia/Colombo', month: 'short', day: 'numeric', year: 'numeric',
    });
    const workTimeFormat = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Colombo', hour: '2-digit', minute: '2-digit', hour12: false,
    });

    async function loadLogs() {
        const error = document.getElementById('load-error');
        error.hidden = true;
        const token = localStorage.getItem('api_token');
        try {
            const [logsRes, techsRes] = await Promise.all([
                fetch('/api/v1/admin/logs/time-tracking', {
                    headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
                }),
                fetch('/api/v1/admin/users/technicians', {
                    headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
                })
            ]);

            if (!(logsRes.ok && techsRes.ok)) throw new Error('Time log request failed');
            allLogs = await logsRes.json();
            allTechs = await techsRes.json();
            populateTechFilter(allTechs);
            renderLogs(allLogs);
        } catch (err) {
            console.error('Error loading time logs:', err);
            error.hidden = false;
            document.getElementById('logsTableBody').innerHTML = Dispatch.rowMessage(7, 'Data unavailable.');
        }
    }

    function populateTechFilter(techs) {
        const select = document.getElementById('filterTech');
        const currentVal = select.value;
        select.innerHTML = '<option value="all">All technicians</option>';

        techs.forEach(tech => {
            const opt = document.createElement('option');
            opt.value = tech.id;
            opt.textContent = tech.name;
            select.appendChild(opt);
        });

        select.value = currentVal;
    }

    function initials(name) {
        const parts = String(name || 'T').trim().split(/\s+/);
        return parts.length >= 2
            ? (parts[0][0] + parts[1][0]).toUpperCase()
            : parts[0].substring(0, 2).toUpperCase();
    }

    function renderLogs(logs) {
        visibleLogs = logs;
        const tbody = document.getElementById('logsTableBody');
        const reviewList = document.getElementById('manualReviewList');
        const showingLogsText = document.getElementById('showingLogsText');

        showingLogsText.textContent = `Showing ${logs.length} ${logs.length === 1 ? 'audit log' : 'audit logs'}`;

        if (logs.length === 0) {
            tbody.innerHTML = Dispatch.rowMessage(7, 'No check-in logs match the current filters.');
            reviewList.innerHTML = '<li class="panel-empty">No logs needing review.</li>';
            document.getElementById('individualOtList').innerHTML = '<li class="panel-empty">No overtime recorded in this view.</li>';
            updateStats(0, 0, 0, 100);
            return;
        }

        let totalHours = 0;
        let totalOtHours = 0;
        let tamperCount = 0;
        let reviewItemsHtml = '';
        const techOtMap = {};

        tbody.innerHTML = logs.map(log => {
            const techName = log.technician ? log.technician.name : 'Unknown';
            const clientAddress = log.job ? log.job.serviceAddress : 'Unknown address';

            const checkInDate = log.checkInTime ? new Date(log.checkInTime) : null;
            const checkOutDate = log.checkOutTime ? new Date(log.checkOutTime) : null;
            const logDate = checkInDate ? displayDateFormat.format(checkInDate) : 'N/A';
            const checkIn = checkInDate ? workTimeFormat.format(checkInDate) : 'N/A';
            const checkOut = checkOutDate ? workTimeFormat.format(checkOutDate) : null;

            const hoursVal = log.regularHours !== null ? parseFloat(log.regularHours) : 0;
            const otHoursVal = log.otHours !== null ? parseFloat(log.otHours) : 0;
            totalHours += Number(log.totalHours ?? (hoursVal + otHoursVal));
            totalOtHours += otHoursVal;

            if (techName && log.otHours !== null && log.otHours > 0) {
                techOtMap[techName] = (techOtMap[techName] || 0) + otHoursVal;
            }

            let otBadge = '<span class="pill pill-neutral">Pending</span>';
            if (log.checkOutTime) {
                otBadge = otHoursVal > 0
                    ? `<span class="pill pill-accent">+${otHoursVal.toFixed(2)} hrs OT</span>`
                    : '<span class="pill pill-neutral">0.00 hrs</span>';
            }

            const otNotes = [
                log.cappedOtHours > 0 ? `${Number(log.cappedOtHours).toFixed(2)}h capped` : '',
                log.poyaHours > 0 ? 'Poya' : '',
                log.isManualOverride ? 'Adjusted' : '',
            ].filter(Boolean).join(' · ');

            let securityStatus = '<span class="pill pill-success">Verified</span>';
            if (log.deviceTamperFlag) {
                tamperCount++;
                securityStatus = '<span class="pill pill-danger">Tamper alert</span>';
                reviewItemsHtml += `
                    <li class="review-item">
                        <button type="button" class="review-item-action" data-focus-job="${Dispatch.escape(String(log.jobId))}">
                            <div>
                                <strong>#JOB-${Dispatch.escape(String(log.jobId))} · ${Dispatch.escape(techName)}</strong>
                                <span class="secondary">${Dispatch.escape(logDate)} · Location deviation</span>
                            </div>
                            <span class="pill pill-danger">Review</span>
                        </button>
                    </li>
                `;
            }

            const shiftRange = checkOut
                ? `${Dispatch.escape(checkIn)} – ${Dispatch.escape(checkOut)}`
                : `${Dispatch.escape(checkIn)} – <span style="color: var(--accent); font-weight: 600;">Active</span>`;

            const workedCell = log.totalHours == null
                ? '<span class="pill pill-accent">On shift</span>'
                : `<strong>${Number(log.totalHours).toFixed(2)} hrs</strong><span class="secondary">${hoursVal.toFixed(2)} hrs regular</span>`;

            const actionBtn = log.checkOutTime
                ? `<button type="button" class="button" data-overtime-id="${Dispatch.escape(String(log.id))}">Adjust OT</button>`
                : `<button type="button" class="button" data-close-log="${Dispatch.escape(String(log.id))}">Close shift</button>`;

            return `
                <tr>
                    <td>
                        <div class="tech-cell">
                            <div class="avatar-badge" aria-hidden="true">${Dispatch.escape(initials(techName))}</div>
                            <div class="tech-meta">
                                <strong>${Dispatch.escape(techName)}</strong>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="record-id">#JOB-${Dispatch.escape(String(log.jobId))}</span>
                        <span class="secondary cell-address" title="${Dispatch.escape(clientAddress)}">${Dispatch.escape(clientAddress)}</span>
                    </td>
                    <td class="nowrap">
                        <strong>${Dispatch.escape(logDate)}</strong>
                        <span class="secondary">${shiftRange}</span>
                    </td>
                    <td class="num-col">${workedCell}</td>
                    <td class="num-col">
                        ${otBadge}
                        ${otNotes ? `<span class="secondary" style="margin-top: 3px;">${Dispatch.escape(otNotes)}</span>` : ''}
                    </td>
                    <td>${securityStatus}</td>
                    <td class="num-col">${actionBtn}</td>
                </tr>
            `;
        }).join('');

        reviewList.innerHTML = reviewItemsHtml || '<li class="panel-empty">All check-ins verified. No deviations.</li>';

        const otListEl = document.getElementById('individualOtList');
        const sortedTechs = Object.entries(techOtMap).sort((a, b) => b[1] - a[1]);
        if (sortedTechs.length > 0) {
            otListEl.innerHTML = sortedTechs.map(([name, hours]) => {
                const pct = Math.min(100, (hours / 40) * 100);
                const nearCap = hours >= 32;
                return `
                    <li class="ot-cap-row">
                        <div class="ot-cap-head">
                            <strong>${Dispatch.escape(name)}</strong>
                            <span class="nowrap" style="font-weight: 600; color: ${nearCap ? '#b45309' : 'var(--accent)'};">
                                ${hours.toFixed(1)} / 40 hrs
                            </span>
                        </div>
                        <div class="ot-cap-track" aria-hidden="true">
                            <span class="ot-cap-fill ${nearCap ? 'near-cap' : ''}" style="width: ${pct}%;"></span>
                        </div>
                    </li>
                `;
            }).join('');
        } else {
            otListEl.innerHTML = '<li class="panel-empty">No overtime recorded in this view.</li>';
        }

        const compliance = logs.length > 0 ? Math.round(((logs.length - tamperCount) / logs.length) * 100) : 100;
        updateStats(totalHours, totalOtHours, tamperCount, compliance);
    }

    document.getElementById('manualReviewList').addEventListener('click', event => {
        const trigger = event.target.closest('[data-focus-job]');
        if (!trigger) return;
        const search = document.getElementById('globalSearchInput');
        search.value = `#JOB-${trigger.dataset.focusJob}`;
        applyFilters();
        search.focus();
    });

    const overtimeDialog = document.getElementById('overtimeDialog');
    const overtimeHours = document.getElementById('overtimeHours');
    const overtimeError = document.getElementById('overtimeError');
    const overtimeSave = document.getElementById('saveOvertime');
    let editingOvertimeLog = null;

    document.getElementById('logsTableBody').addEventListener('click', event => {
        const button = event.target.closest('[data-overtime-id]');
        if (!button) return;
        editingOvertimeLog = allLogs.find(log => String(log.id) === button.dataset.overtimeId);
        if (!editingOvertimeLog) return;
        overtimeHours.value = editingOvertimeLog.otHours ?? 0;
        overtimeError.hidden = true;
        document.getElementById('overtimeContext').textContent =
            (editingOvertimeLog.technician?.name ?? 'Technician') + ' · Job #' + editingOvertimeLog.jobId;
        Dispatch.openDialog('overtimeDialog');
    });

    document.getElementById('cancelOvertime').addEventListener('click', () => overtimeDialog.close());
    document.getElementById('overtimeForm').addEventListener('submit', async event => {
        event.preventDefault();
        if (!editingOvertimeLog || overtimeSave.disabled) return;
        overtimeSave.disabled = true;
        overtimeError.hidden = true;
        try {
            const response = await fetch(`/api/v1/admin/logs/time-tracking/${editingOvertimeLog.id}/override`, {
                method: 'POST',
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ot_hours: Number(overtimeHours.value)}),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.ot_hours?.[0] || result.message || 'Could not save overtime.');
            Object.assign(editingOvertimeLog, result.timeLog);
            overtimeDialog.close();
            applyFilters();
            document.getElementById('overtimeStatus').textContent = 'Overtime updated.';
        } catch (error) {
            overtimeError.textContent = error.message;
            overtimeError.hidden = false;
        } finally {
            overtimeSave.disabled = false;
        }
    });

    const closeDialog = document.getElementById('close-missed-checkout');
    const closeForm = document.getElementById('missed-checkout-form');
    const closeError = document.getElementById('missed-checkout-error');
    let closingLog;
    let initialCheckIn;

    document.getElementById('logsTableBody').addEventListener('click', event => {
        const button = event.target.closest('[data-close-log]');
        if (!button) return;
        closingLog = allLogs.find(log => String(log.id) === button.dataset.closeLog);
        if (!closingLog) return;
        closeForm.reset();
        closeError.hidden = true;
        initialCheckIn = Dispatch.toScheduleInput(new Date(closingLog.checkInTime));
        closeForm.elements.check_in.value = initialCheckIn;
        document.getElementById('missed-checkout-context').textContent =
            (closingLog.technician?.name ?? 'Technician') + ' · Job #' + closingLog.jobId;
        Dispatch.openDialog('close-missed-checkout');
    });
    document.getElementById('cancel-missed-checkout').addEventListener('click', () => closeDialog.close());
    closeForm.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = closeForm.querySelector('[type="submit"]');
        submit.disabled = true;
        closeError.hidden = true;
        const log = closingLog;
        const data = {
            check_out: closeForm.elements.check_out.value + '+05:30',
            reason: closeForm.elements.reason.value.trim(),
        };
        const checkIn = closeForm.elements.check_in.value;
        if (checkIn && checkIn !== initialCheckIn) data.check_in = checkIn + '+05:30';
        try {
            const response = await fetch(`/api/v1/admin/logs/time-tracking/${log.id}/close-missed-checkout`, {
                method: 'POST',
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors ?? {})[0]?.[0] || result.message);
            Object.assign(log, result.timeLog);
            closeDialog.close();
            applyFilters();
            document.getElementById('overtimeStatus').textContent = 'Missed checkout recorded.';
        } catch (error) {
            closeError.textContent = error.message || 'Could not close the time log.';
            closeError.hidden = false;
        } finally {
            submit.disabled = false;
        }
    });

    function updateStats(totalHours, totalOtHours, tamperCount, compliance) {
        document.getElementById('totalHoursText').textContent = `${totalHours.toFixed(1)} hrs`;
        document.getElementById('totalOtHoursText').textContent = `${totalOtHours.toFixed(1)} hrs`;
        const tamperEl = document.getElementById('tamperCountText');
        tamperEl.textContent = tamperCount;
        tamperEl.classList.toggle('metric-danger', tamperCount > 0);
        document.getElementById('complianceText').textContent = `${compliance}%`;
        document.getElementById('complianceBar').style.width = `${compliance}%`;
    }

    function applyFilters() {
        const dateVal = document.getElementById('filterDate').value;
        const techVal = document.getElementById('filterTech').value;
        const searchVal = document.getElementById('globalSearchInput').value.toLowerCase();

        let filtered = allLogs;

        if (dateVal) {
            filtered = filtered.filter(log => {
                const logDate = log.checkInTime ? workDateFormat.format(new Date(log.checkInTime)) : '';
                return logDate === dateVal;
            });
        }

        if (techVal !== 'all') {
            filtered = filtered.filter(log => log.technician && log.technician.id == techVal);
        }

        if (searchVal) {
            filtered = filtered.filter(log => {
                const idMatch = `#job-${log.jobId}`.includes(searchVal) || String(log.jobId).includes(searchVal);
                const techMatch = log.technician && log.technician.name.toLowerCase().includes(searchVal);
                const addressMatch = log.job && log.job.serviceAddress.toLowerCase().includes(searchVal);
                return idMatch || techMatch || addressMatch;
            });
        }

        renderLogs(filtered);
    }

    function resetFilters() {
        document.getElementById('filterDate').value = '';
        document.getElementById('filterTech').value = 'all';
        document.getElementById('globalSearchInput').value = '';
        renderLogs(allLogs);
    }

    function exportReport() {
        if (!visibleLogs.length) return;
        const csvCell = value => `"${String(value ?? '').replace(/"/g, '""')}"`;
        const rows = [
            ['Date', 'Technician', 'Job ID', 'Address', 'In-Time', 'Out-Time', 'Worked Hours', 'Regular Hours', 'Credited OT', 'Status'],
            ...visibleLogs.map(log => [
                log.checkInTime ? workDateFormat.format(new Date(log.checkInTime)) : '',
                log.technician?.name ?? 'Unknown',
                `#JOB-${log.jobId}`,
                log.job?.serviceAddress ?? '',
                log.checkInTime ? workTimeFormat.format(new Date(log.checkInTime)) : '',
                log.checkOutTime ? workTimeFormat.format(new Date(log.checkOutTime)) : 'Active',
                log.totalHours ?? '',
                log.regularHours ?? '',
                log.otHours ?? '',
                log.deviceTamperFlag ? 'Tamper alert' : 'Verified',
            ]),
        ];
        const csv = rows.map(row => row.map(csvCell).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `time-audit-${workDateFormat.format(new Date())}.csv`;
        link.click();
        URL.revokeObjectURL(link.href);
    }

    document.getElementById('globalSearchInput').addEventListener('input', applyFilters);
    loadLogs();
</script>
@endsection
