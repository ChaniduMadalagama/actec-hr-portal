@extends('layouts.dispatch')

@section('title', 'Time & audit')
@section('admin-utilities', '1')

@section('header-actions')
<a class="button primary" href="/jobs/create">+ New dispatch</a>
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Time & audit', 'description' => 'Review technician hours, overtime and logs flagged for review.'])
<div class="message" id="load-error" hidden><span role="status">Could not load time logs.</span> <button class="button" type="button" onclick="loadLogs()">Retry</button></div>

<dl class="metrics panel" aria-label="Summary">
    <div><dt>Worked hours</dt><dd id="totalHoursText">–</dd></div>
    <div><dt>Credited overtime</dt><dd id="totalOtHoursText">–</dd></div>
    <div><dt>Flagged logs</dt><dd id="tamperCountText">–</dd></div>
    <div><dt>Compliance</dt><dd id="complianceText">–</dd><div class="bar-track" aria-hidden="true"><span id="complianceBar" class="bg-secondary"></span></div></div>
</dl>

<p class="secondary">Automatic OT is capped at 40 hours per technician, Monday–Sunday in Sri Lanka. Weekend and Poya work qualifies as overtime. Worked hours are recorded in full.</p>

<!-- Data Grid (Table Section) -->
<div class="panel rounded-lg overflow-hidden flex flex-col">
    <div class="panel-heading"><h2>Audit log</h2><button class="button" type="button" onclick="exportReport()">Export report</button></div>
    <div class="toolbar audit-filters">
        @include('dispatch.search', ['label' => 'Search logs', 'placeholder' => 'Technician, job or address…'])
        <label class="field select">Date<input id="filterDate" name="date" type="date" onchange="applyFilters()"></label>
        <label class="field select">Technician
            <select id="filterTech" name="technician" onchange="applyFilters()"><option value="all">All technicians</option></select>
        </label>
        <button class="button" type="button" onclick="resetFilters()">Reset filters</button>
    </div>
    <!-- Table Content -->
    <div class="table-scroll admin-table-scroll" tabindex="0" role="region" aria-label="Table results">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant">
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">Date</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">Technician</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">Job ID</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">Client Address</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">In-Time</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">Out-Time</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant text-right">Reg Hours</th>
                    <th scope="col" class="p-4 text-[11px] text-secondary text-right">Credited OT</th>
                    <th scope="col" class="p-4 text-[11px] text-on-surface-variant">Audit Status</th>
                </tr>
            </thead>
            <tbody id="logsTableBody" class="divide-y divide-outline-variant">
                <tr>
                    <td colspan="9" class="p-4 text-center text-outline">Loading time logs…</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="table-footer"><span id="showingLogsText" role="status">Loading logs…</span></div>
</div>

<!-- Contextual Info Cards -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <section class="panel p-4">
        <h2>Service map</h2>
        <p class="secondary mt-2">See where open jobs are scheduled.</p>
        <a class="button mt-4" href="/dashboard">View dispatch map</a>
    </section>

    <div class="panel p-6 rounded-lg">
        <h3 class="text-headline-sm text-on-surface mb-4 flex items-center gap-2 font-semibold">
            <span aria-hidden="true" class="material-symbols-outlined text-secondary">group</span>
            Individual Overtime
        </h3>
        <ul id="individualOtList" class="space-y-3">
            <li class="py-2 text-center text-on-surface-variant">No data available.</li>
        </ul>
    </div>

    <div class="panel p-6 rounded-lg">
        <h3 class="text-headline-sm text-on-surface mb-4 flex items-center gap-2 font-semibold">
            <span aria-hidden="true" class="material-symbols-outlined text-secondary">pending_actions</span>
            Manual Reviews
        </h3>
        <ul id="manualReviewList" class="space-y-4 divide-y divide-outline-variant">
            <li class="py-2 text-center text-on-surface-variant">No logs needing review.</li>
        </ul>
    </div>
</div>
<dialog id="overtimeDialog" class="admin-dialog" aria-labelledby="overtimeTitle">
    <div class="dialog-heading border-b border-outline-variant">
        <h2 id="overtimeTitle">Adjust overtime</h2>
        <p class="secondary" id="overtimeContext"></p>
    </div>
    <form id="overtimeForm" class="dialog-body space-y-4">
        <label class="field">Overtime hours
            <input id="overtimeHours" name="ot_hours" type="number" min="0" step="0.01" required>
        </label>
        <p class="secondary">Set this to 0 to remove credited OT. Worked hours are preserved and the weekly cap still applies.</p>
        <p id="overtimeError" class="message" role="alert" hidden></p>
        <div class="actions justify-end">
            <button class="button" type="button" id="cancelOvertime">Cancel</button>
            <button class="button primary" type="submit" id="saveOvertime">Save hours</button>
        </div>
    </form>
</dialog>
<p class="secondary" role="status" id="overtimeStatus"></p>
@endsection

@section('scripts')
<script>
    let allLogs = [];
    let allTechs = [];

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

            if (!(logsRes.ok && techsRes.ok)) throw new Error("Time log request failed");
            {
                allLogs = await logsRes.json();
                allTechs = await techsRes.json();
                populateTechFilter(allTechs);
                renderLogs(allLogs);
            }
        } catch (err) {
            console.error('Error loading time logs:', err);
            error.hidden = false;
            document.getElementById('logsTableBody').innerHTML = Dispatch.rowMessage(9, 'Data unavailable.');
        }
    }

    function populateTechFilter(techs) {
        const select = document.getElementById('filterTech');
        const currentVal = select.value;
        select.innerHTML = '<option value="all" class="bg-surface-container-low text-on-surface">All Technicians</option>';

        techs.forEach(tech => {
            const opt = document.createElement('option');
            opt.value = tech.id;
            opt.textContent = tech.name;
            select.appendChild(opt);
        });

        select.value = currentVal;
    }

    function renderLogs(logs) {
        const tbody = document.getElementById('logsTableBody');
        const reviewList = document.getElementById('manualReviewList');
        const showingLogsText = document.getElementById('showingLogsText');

        showingLogsText.innerText = `Showing ${logs.length} audit logs`;

        if (logs.length === 0) {
            tbody.innerHTML = `<tr><td colspan="9" class="p-4 text-center text-outline">No check-in logs recorded.</td></tr>`;
            reviewList.innerHTML = `<li class="py-2 text-center text-on-surface-variant">No logs needing review.</li>`;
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
            const clientAddress = log.job ? log.job.serviceAddress : 'Unknown Address';

            const logDate = log.checkInTime ? new Date(log.checkInTime).toLocaleDateString() : 'N/A';
            const checkIn = log.checkInTime ? new Date(log.checkInTime).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'N/A';
            const checkOut = log.checkOutTime ? new Date(log.checkOutTime).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'N/A';
            const hoursVal = log.regularHours !== null ? parseFloat(log.regularHours) : 0;
            const otHoursVal = log.otHours !== null ? parseFloat(log.otHours) : 0;
            totalHours += Number(log.totalHours ?? (hoursVal + otHoursVal));
            totalOtHours += otHoursVal;

            const regHoursDisplay = log.regularHours !== null ? `${log.regularHours} hrs` : 'Active';
            const otHoursDisplay = log.otHours !== null ? (log.otHours > 0 ? `<span class="text-secondary font-bold">${log.otHours} hrs</span>` : '0 hrs') : '-';

            // Aggregate OT per technician
            if (techName && log.otHours !== null && log.otHours > 0) {
                if (!techOtMap[techName]) techOtMap[techName] = 0;
                techOtMap[techName] += parseFloat(log.otHours);
            }

            // Security/Tamper Alert Status
            let securityStatus = `<span class="inline-flex items-center gap-1 px-3 py-1 rounded bg-green-500/10 text-green-800 font-semibold border border-green-500/20"><span aria-hidden="true" class="material-symbols-outlined text-sm">check_circle</span>Verified</span>`;
            if (log.deviceTamperFlag) {
                tamperCount++;
                securityStatus = `<span class="inline-flex items-center gap-1 px-3 py-1 rounded bg-red-500/10 text-red-800 font-semibold border border-red-500/20"><span aria-hidden="true" class="material-symbols-outlined text-sm">warning</span>Tamper Alert</span>`;

                reviewItemsHtml += `
                    <li class="flex items-center justify-between py-2 first:pt-0">
                        <div class="flex flex-col">
                            <span class="font-bold text-on-surface">Job #JOB-${log.jobId}</span>
                            <span class="text-xs text-on-surface-variant">${escapeHtml(techName)} · Location deviation</span>
                        </div>
                        <span class="text-error font-bold text-xs">REVIEW REQUIRED</span>
                    </li>
                `;
            }

            return `
                <tr class="hover:bg-white/[0.02] transition-colors">
                    <td class="p-4 text-on-surface">${logDate}</td>
                    <td class="p-4">
                        <div class="flex items-center gap-2">
                            <div class="h-8 w-8 rounded-md overflow-hidden bg-surface-container-low text-primary flex items-center justify-center font-bold text-xs border border-outline-variant">${escapeHtml(techName.substring(0, 2).toUpperCase())}</div>
                            <span class="font-medium text-on-surface">${escapeHtml(techName)}</span>
                        </div>
                    </td>
                    <td class="p-4 text-secondary-fixed-dim font-bold">#JOB-${log.jobId}</td>
                    <td class="p-4 text-on-surface-variant max-w-[200px] truncate" title="${escapeHtml(clientAddress)}">${escapeHtml(clientAddress)}</td>
                    <td class="p-4 text-body-sm">${checkIn}</td>
                    <td class="p-4 text-body-sm">${checkOut}</td>
                    <td class="p-4 font-bold text-right text-on-surface">${regHoursDisplay}</td>
                    <td class="p-4 text-right text-on-surface">
                        ${otHoursDisplay}
                        ${log.cappedOtHours > 0 ? `<span class="secondary">${Number(log.cappedOtHours).toFixed(2)} hrs capped</span>` : ''}
                        ${log.poyaHours > 0 ? '<span class="secondary">Includes Poya work</span>' : ''}
                        ${log.isManualOverride ? '<span class="secondary">Adjusted</span>' : ''}
                        ${log.checkOutTime ? `<button type="button" class="button" data-overtime-id="${escapeHtml(String(log.id))}">Adjust</button>` : ''}
                    </td>
                    <td class="p-4">${securityStatus}</td>
                </tr>
            `;
        }).join('');

        if (reviewItemsHtml) {
            reviewList.innerHTML = reviewItemsHtml;
        } else {
            reviewList.innerHTML = `<li class="py-2 text-center text-on-surface-variant">All check-ins verified. No deviations.</li>`;
        }

        // Render Individual OT List
        const otListEl = document.getElementById('individualOtList');
        const sortedTechs = Object.entries(techOtMap).sort((a, b) => b[1] - a[1]);
        if (sortedTechs.length > 0) {
            otListEl.innerHTML = sortedTechs.map(([name, hours]) => `
                <li class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low border border-outline-variant">
                    <div class="flex items-center gap-3">
                        <div class="h-8 w-8 rounded-md bg-secondary/20 text-secondary flex items-center justify-center font-bold text-xs">
                            ${escapeHtml(name.substring(0, 2).toUpperCase())}
                        </div>
                        <span class="font-semibold text-on-surface">${escapeHtml(name)}</span>
                    </div>
                    <span class="font-bold text-secondary">${hours.toFixed(1)} hrs</span>
                </li>
            `).join('');
        } else {
            otListEl.innerHTML = `<li class="py-2 text-center text-on-surface-variant">No overtime recorded in this view.</li>`;
        }

        const compliance = logs.length > 0 ? Math.round(((logs.length - tamperCount) / logs.length) * 100) : 100;
        updateStats(totalHours, totalOtHours, tamperCount, compliance);
    }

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

    function updateStats(totalHours, totalOtHours, tamperCount, compliance) {
        document.getElementById('totalHoursText').innerText = totalHours.toFixed(1);
        document.getElementById('totalOtHoursText').innerText = totalOtHours.toFixed(1);
        document.getElementById('tamperCountText').innerText = tamperCount;
        document.getElementById('complianceText').innerText = `${compliance}%`;
        document.getElementById('complianceBar').style.width = `${compliance}%`;
    }

    function applyFilters() {
        const dateVal = document.getElementById('filterDate').value;
        const techVal = document.getElementById('filterTech').value;
        const searchVal = document.getElementById('globalSearchInput').value.toLowerCase();

        let filtered = allLogs;

        if (dateVal) {
            filtered = filtered.filter(log => {
                const logDate = log.checkInTime ? log.checkInTime.split('T')[0] : '';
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
        alert("Preparing time tracking audit report download...");
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // Search input listener linked to global search input
    document.getElementById('globalSearchInput').addEventListener('input', applyFilters);

    // Initial load
    loadLogs();
</script>
@endsection
