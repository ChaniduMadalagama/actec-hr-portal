@extends('layouts.dispatch')

@section('title', 'Settings')

@section('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endsection

@section('header-actions')
<button type="button" class="button" id="refreshSettingsBtn" onclick="loadAccessData()">Refresh</button>
@endsection

@section('content')
@include('dispatch.heading', [
    'heading' => 'Settings & live access map',
    'description' => 'Monitor live technician GPS coordinates, check-in locations, and active overtime rules.',
])
<div class="message" id="settings-error" hidden>
    <span role="status">Could not load live technician and check-in locations.</span>
    <button class="button" type="button" onclick="loadAccessData()">Retry</button>
</div>

<dl class="metrics panel" aria-label="Live access summary">
    <div>
        <dt>Tracked technicians</dt>
        <dd id="statTrackedTechs">–</dd>
        <span class="metric-sub" id="statTechTotal">With GPS coordinates</span>
    </div>
    <div>
        <dt>On duty now</dt>
        <dd id="statOnDutyTechs" class="metric-accent">–</dd>
        <span class="metric-sub">Active field status</span>
    </div>
    <div>
        <dt>Logged check-ins</dt>
        <dd id="statCheckIns">–</dd>
        <span class="metric-sub">With GPS coordinates</span>
    </div>
    <div>
        <dt>Flagged locations</dt>
        <dd id="statFlaggedLocations">–</dd>
        <span class="metric-sub">Tamper or deviation alerts</span>
    </div>
</dl>

<div class="two-col-grid" style="grid-template-columns: minmax(0, 1.45fr) minmax(280px, 1fr); margin-bottom: 16px;">
    <section class="panel" aria-labelledby="access-map-heading">
        <div class="panel-heading">
            <div>
                <h2 id="access-map-heading">Live access map</h2>
                <p id="accessMapSummary">Loading GPS markers…</p>
            </div>
            <div class="actions">
                <select id="mapLayerFilter" aria-label="Map layer filter" style="min-height: 35px; padding: 4px 8px; border: 1px solid #b9c5d6; border-radius: 6px; background: var(--surface); font-size: 13px;">
                    <option value="all">All markers</option>
                    <option value="technicians">Technicians only</option>
                    <option value="checkins">Check-ins only</option>
                    <option value="flagged">Flagged only</option>
                </select>
                <button type="button" class="button" id="fitAccessMapBtn" disabled>Fit all</button>
            </div>
        </div>
        <div id="accessMap" style="height: 380px; border-top: 1px solid var(--line); border-radius: 0 0 var(--radius) var(--radius); background: #e9eff5;" role="region" aria-label="Live technician and check-in map"></div>
    </section>

    <section class="panel" aria-labelledby="ot-rules-heading">
        <div class="panel-heading">
            <div>
                <h2 id="ot-rules-heading">Active overtime &amp; audit rules</h2>
                <p>Server configuration from <code>config/overtime.php</code></p>
            </div>
        </div>
        <ul class="ot-cap-list">
            <li class="ot-cap-row">
                <div class="ot-cap-head">
                    <strong>Timezone</strong>
                    <span class="pill pill-neutral">{{ config('overtime.timezone', 'Asia/Colombo') }}</span>
                </div>
            </li>
            <li class="ot-cap-row">
                <div class="ot-cap-head">
                    <strong>Weekly OT cap</strong>
                    <span class="pill pill-accent">{{ config('overtime.weekly_cap_hours', 40) }} hrs / week</span>
                </div>
                <span class="secondary">Applied Monday–Sunday per technician</span>
            </li>
            <li class="ot-cap-row">
                <div class="ot-cap-head">
                    <strong>Regular workday</strong>
                    <span class="pill pill-neutral">{{ config('overtime.regular_hours_per_day', 8) }} hrs / day</span>
                </div>
                <span class="secondary">Hours beyond this count toward eligible OT</span>
            </li>
            <li class="ot-cap-row">
                <div class="ot-cap-head">
                    <strong>Weekends &amp; Full Moon Poya</strong>
                    <span class="pill pill-success">100% OT eligible</span>
                </div>
                <span class="secondary">{{ count(config('overtime.poya_dates', [])) }} Poya dates configured</span>
            </li>
        </ul>
    </section>
</div>

<section class="panel" aria-labelledby="access-log-heading">
    <div class="panel-heading">
        <div>
            <h2 id="access-log-heading">Recent GPS &amp; check-in activity</h2>
            <p>Click any row with coordinates to focus it on the map</p>
        </div>
    </div>
    <div class="toolbar" style="border-top: 1px solid var(--line);">
        @include('dispatch.search', ['label' => 'Search activity', 'placeholder' => 'Technician, job ID or address…'])
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Access activity table">
        <table style="min-width: 760px;">
            <thead>
                <tr>
                    <th scope="col">Technician</th>
                    <th scope="col">Activity / Job</th>
                    <th scope="col">Coordinates</th>
                    <th scope="col">Timestamp (SL)</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody id="accessTableBody">
                <tr><td colspan="5" class="table-message">Loading access activity…</td></tr>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span id="accessShowingText" role="status">Loading…</span>
    </div>
</section>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    const colomboCenter = [6.9271, 79.8612];
    const dateTimeFormat = new Intl.DateTimeFormat(undefined, {
        timeZone: 'Asia/Colombo', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false,
    });

    let accessMap;
    let markerGroup;
    let allTechnicians = [];
    let allLogs = [];
    let markerRefs = new Map();

    if (window.L) {
        accessMap = L.map('accessMap', { scrollWheelZoom: false }).setView(colomboCenter, 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(accessMap);
        markerGroup = L.featureGroup().addTo(accessMap);
    }

    function validCoords(lat, lng) {
        if (lat == null || lng == null || lat === '' || lng === '') return null;
        const nLat = Number(lat);
        const nLng = Number(lng);
        return Number.isFinite(nLat) && Number.isFinite(nLng) && Math.abs(nLat) <= 90 && Math.abs(nLng) <= 180
            ? [nLat, nLng] : null;
    }

    function initials(name) {
        const parts = String(name || 'T').trim().split(/\s+/);
        return parts.length >= 2
            ? (parts[0][0] + parts[1][0]).toUpperCase()
            : parts[0].substring(0, 2).toUpperCase();
    }

    function fitAllMarkers() {
        const layers = [];
        markerGroup?.eachLayer(layer => {
            const ll = layer.getLatLng?.();
            if (ll && (Math.abs(ll.lat) > 0.01 || Math.abs(ll.lng) > 0.01)) {
                layers.push(layer);
            }
        });
        if (layers.length) {
            accessMap.fitBounds(L.featureGroup(layers).getBounds(), { padding: [32, 32], maxZoom: 15 });
        } else {
            const bounds = markerGroup?.getBounds();
            if (bounds?.isValid()) accessMap.fitBounds(bounds, { padding: [32, 32], maxZoom: 15 });
        }
    }

    document.getElementById('fitAccessMapBtn').addEventListener('click', fitAllMarkers);
    document.getElementById('mapLayerFilter').addEventListener('change', renderMap);
    document.getElementById('globalSearchInput').addEventListener('input', renderTable);

    async function loadAccessData() {
        const errEl = document.getElementById('settings-error');
        const btn = document.getElementById('refreshSettingsBtn');
        errEl.hidden = true;
        btn.disabled = true;
        try {
            const [techs, logs] = await Promise.all([
                Dispatch.request('/api/v1/admin/users/technicians'),
                Dispatch.request('/api/v1/admin/logs/time-tracking'),
            ]);
            allTechnicians = Array.isArray(techs) ? techs : [];
            allLogs = Array.isArray(logs) ? logs : [];
            updateKpis();
            renderMap();
            renderTable();
        } catch (err) {
            console.error('Error loading access data:', err);
            errEl.hidden = false;
            document.getElementById('accessTableBody').innerHTML = Dispatch.rowMessage(5, 'Access data unavailable.');
        } finally {
            btn.disabled = false;
        }
    }

    function updateKpis() {
        const trackedTechs = allTechnicians.filter(t => validCoords(t.lastLat, t.lastLng) !== null).length;
        const onDuty = allTechnicians.filter(t => t.currentStatus === 'on_duty').length;
        const checkInsWithGps = allLogs.filter(l => validCoords(l.checkInLat, l.checkInLng) !== null).length;
        const flagged = allLogs.filter(l => l.deviceTamperFlag).length;

        document.getElementById('statTrackedTechs').textContent = trackedTechs;
        document.getElementById('statTechTotal').textContent = `Out of ${allTechnicians.length} technicians`;
        document.getElementById('statOnDutyTechs').textContent = onDuty;
        document.getElementById('statCheckIns').textContent = checkInsWithGps;
        const flaggedEl = document.getElementById('statFlaggedLocations');
        flaggedEl.textContent = flagged;
        flaggedEl.classList.toggle('metric-danger', flagged > 0);
    }

    function renderMap() {
        if (!accessMap || !markerGroup) return;
        markerGroup.clearLayers();
        markerRefs.clear();

        const layer = document.getElementById('mapLayerFilter').value;
        let count = 0;

        if (layer === 'all' || layer === 'technicians') {
            allTechnicians.forEach(tech => {
                const coords = validCoords(tech.lastLat, tech.lastLng);
                if (!coords) return;
                count++;
                const marker = L.circleMarker(coords, {
                    radius: 8,
                    color: '#2451bf',
                    fillColor: '#2451bf',
                    fillOpacity: 0.85,
                    weight: 2,
                }).bindPopup(`
                    <strong>${Dispatch.escape(tech.name)}</strong><br>
                    Status: ${tech.currentStatus === 'on_duty' ? 'On duty' : 'Off duty'}<br>
                    ${tech.lastLocationUpdatedAt ? 'Updated: ' + Dispatch.escape(dateTimeFormat.format(new Date(tech.lastLocationUpdatedAt))) : 'Live GPS'}
                `).addTo(markerGroup);
                markerRefs.set(`tech-${tech.id}`, marker);
            });
        }

        if (layer === 'all' || layer === 'checkins' || layer === 'flagged') {
            allLogs.forEach(log => {
                if (layer === 'flagged' && !log.deviceTamperFlag) return;
                const coords = validCoords(log.checkInLat, log.checkInLng);
                if (!coords) return;
                count++;
                const color = log.deviceTamperFlag ? '#991b1b' : '#166534';
                const marker = L.circleMarker(coords, {
                    radius: 7,
                    color,
                    fillColor: color,
                    fillOpacity: 0.8,
                    weight: 2,
                }).bindPopup(`
                    <strong>#JOB-${Dispatch.escape(String(log.jobId))} · ${Dispatch.escape(log.technician?.name || 'Technician')}</strong><br>
                    ${Dispatch.escape(log.job?.serviceAddress || '')}<br>
                    ${log.checkInTime ? 'Check-in: ' + Dispatch.escape(dateTimeFormat.format(new Date(log.checkInTime))) : ''}<br>
                    Status: ${log.deviceTamperFlag ? 'Tamper alert' : 'Verified'}
                `).addTo(markerGroup);
                markerRefs.set(`log-${log.id}`, marker);
            });
        }

        document.getElementById('fitAccessMapBtn').disabled = count === 0;
        document.getElementById('accessMapSummary').textContent = count > 0
            ? `${count} GPS ${count === 1 ? 'marker' : 'markers'} plotted`
            : 'No GPS coordinates recorded yet for this filter';

        if (count > 0) fitAllMarkers();
        else accessMap.setView(colomboCenter, 12);
    }

    function renderTable() {
        const q = document.getElementById('globalSearchInput').value.trim().toLowerCase();
        const tbody = document.getElementById('accessTableBody');

        const rows = [
            ...allLogs.map(log => ({
                key: `log-${log.id}`,
                tech: log.technician?.name || 'Unknown',
                activity: `#JOB-${log.jobId}`,
                sub: log.job?.serviceAddress || 'Job check-in',
                coords: validCoords(log.checkInLat, log.checkInLng),
                time: log.checkInTime ? dateTimeFormat.format(new Date(log.checkInTime)) : 'N/A',
                sortAt: log.checkInTime ? new Date(log.checkInTime).getTime() : 0,
                pill: log.deviceTamperFlag
                    ? '<span class="pill pill-danger">Tamper alert</span>'
                    : '<span class="pill pill-success">Verified</span>',
            })),
            ...allTechnicians.filter(t => validCoords(t.lastLat, t.lastLng)).map(tech => ({
                key: `tech-${tech.id}`,
                tech: tech.name,
                activity: 'Live GPS ping',
                sub: tech.currentStatus === 'on_duty' ? 'On duty' : 'Off duty',
                coords: validCoords(tech.lastLat, tech.lastLng),
                time: tech.lastLocationUpdatedAt ? dateTimeFormat.format(new Date(tech.lastLocationUpdatedAt)) : 'N/A',
                sortAt: tech.lastLocationUpdatedAt ? new Date(tech.lastLocationUpdatedAt).getTime() : 0,
                pill: tech.currentStatus === 'on_duty'
                    ? '<span class="pill pill-accent">On duty</span>'
                    : '<span class="pill pill-neutral">Off duty</span>',
            })),
        ].sort((a, b) => b.sortAt - a.sortAt)
         .filter(item => !q || item.tech.toLowerCase().includes(q) || item.activity.toLowerCase().includes(q) || item.sub.toLowerCase().includes(q));

        document.getElementById('accessShowingText').textContent = `Showing ${rows.length} ${rows.length === 1 ? 'record' : 'records'}`;

        if (!rows.length) {
            tbody.innerHTML = Dispatch.rowMessage(5, 'No matching GPS or check-in activity.');
            return;
        }

        tbody.innerHTML = rows.map(item => `
            <tr data-marker-key="${Dispatch.escape(item.key)}" style="${item.coords ? 'cursor: pointer;' : ''}">
                <td>
                    <div class="tech-cell">
                        <div class="avatar-badge" aria-hidden="true">${Dispatch.escape(initials(item.tech))}</div>
                        <div class="tech-meta"><strong>${Dispatch.escape(item.tech)}</strong></div>
                    </div>
                </td>
                <td>
                    <span class="record-id">${Dispatch.escape(item.activity)}</span>
                    <span class="secondary cell-address">${Dispatch.escape(item.sub)}</span>
                </td>
                <td class="nowrap">${item.coords ? `${item.coords[0].toFixed(4)}, ${item.coords[1].toFixed(4)}` : '<span class="secondary">No GPS</span>'}</td>
                <td class="nowrap">${Dispatch.escape(item.time)}</td>
                <td>${item.pill}</td>
            </tr>
        `).join('');
    }

    document.getElementById('accessTableBody').addEventListener('click', event => {
        const row = event.target.closest('tr[data-marker-key]');
        if (!row || !accessMap) return;
        const marker = markerRefs.get(row.dataset.markerKey);
        if (!marker) return;
        accessMap.setView(marker.getLatLng(), 15);
        marker.openPopup();
    });

    loadAccessData();
</script>
@endsection
