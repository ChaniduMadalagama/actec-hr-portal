(() => {
    const { labels, escape, status, matches, schedule, request, rowMessage } = Dispatch;
    const search = document.querySelector('#globalSearchInput');
    const tbody = document.querySelector('#activeJobsTableBody');
    const error = document.querySelector('#overview-error');
    const refresh = document.querySelector('#refresh-overview');
    const breakdown = document.querySelector('#status-breakdown');
    const mapNote = document.querySelector('#map-note');
    const mapElement = document.querySelector('#map');
    const siteCount = document.querySelector('#map-site-count');
    const mapDialog = document.querySelector('#service-map-dialog');
    const expandMap = document.querySelector('#expand-service-map');
    const fitButtons = [...document.querySelectorAll('#fit-service-map, #fit-expanded-map')];
    const updated = document.querySelector('#last-updated');
    const formatTime = new Intl.DateTimeFormat(undefined, { timeZone: 'Asia/Colombo', hour: 'numeric', minute: '2-digit' });
    const origin = [6.9271, 79.8612];
    let openJobs = null;
    let busy = false;
    let map;
    let pins;
    let siteSignature;

    if (window.L) {
        map = L.map(mapElement, { scrollWheelZoom: false }).setView(origin, 12);
        expandMap.disabled = false;
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).on('tileerror', () => {
            mapNote.hidden = false;
            mapNote.textContent = 'Some map tiles could not load. Job locations are still shown where available.';
        }).addTo(map);
        pins = L.featureGroup().addTo(map);
    } else {
        mapElement.hidden = true;
        mapNote.hidden = false;
        mapNote.textContent = 'The map is unavailable. Service jobs are listed in the queue.';
    }

    function fitSites() {
        const bounds = pins?.getBounds();
        if (bounds?.isValid()) map.fitBounds(bounds, { padding: [32, 32], maxZoom: 16, animate: false });
    }

    for (const button of fitButtons) button.addEventListener('click', fitSites);
    expandMap.addEventListener('click', () => {
        mapDialog.showModal();
        document.querySelector('#expanded-map-viewport').append(mapElement);
        map.invalidateSize({ pan: false });
    });
    mapDialog.addEventListener('close', () => {
        document.querySelector('#service-map-preview').append(mapElement);
        map.invalidateSize({ pan: false });
    });

    const directionsUrl = (lat, lng) =>
        'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(`${lat},${lng}`);

    function siteCoordinates(job) {
        if (job.latitude == null || job.longitude == null || job.latitude === '' || job.longitude === '') return null;
        const lat = Number(job.latitude);
        const lng = Number(job.longitude);
        return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180
            ? [lat, lng] : null;
    }

    function renderQueue() {
        if (!openJobs) return;
        const query = search.value.trim().toLowerCase();
        const filtered = openJobs.filter(job => matches(job, query));
        document.querySelector('#queue-results').textContent = `${filtered.length} open ${filtered.length === 1 ? 'job' : 'jobs'}`;
        tbody.innerHTML = filtered.length ? filtered.map(job => {
            const coords = siteCoordinates(job);
            return `
            <tr>
                <td class="record-id">#JOB-${escape(job.id)}</td>
                <td><strong>${escape(job.clientName || 'Unknown client')}</strong>
                    ${coords ? `<a class="secondary" href="${directionsUrl(...coords)}" target="_blank" rel="noopener" aria-label="Directions for job #${escape(job.id)} (opens in a new tab)">Directions</a>` : ''}
                </td>
                <td>${escape(job.technician?.name || 'Unassigned')}</td>
                <td>${status(job.status)}</td>
                <td class="schedule">${schedule(job.scheduledAt)}</td>
            </tr>`;
        }).join('') : rowMessage(5, query ? 'No open jobs match your search.' : 'No open service jobs.');
    }

    function renderMap(jobs) {
        const sites = jobs.flatMap(job => {
            const coords = siteCoordinates(job);
            return coords ? [{ job, lat: coords[0], lng: coords[1] }] : [];
        });
        siteCount.textContent = `${sites.length} of ${jobs.length} open job sites mapped`;
        if (!map) return;
        for (const button of fitButtons) button.disabled = sites.length === 0;
        const signature = JSON.stringify(sites.map(({ job, lat, lng }) => [job.id, lat, lng, job.status, job.clientName, job.serviceAddress, job.technician?.name]));
        if (signature === siteSignature) return;
        siteSignature = signature;
        pins.clearLayers();
        for (const { job, lat, lng } of sites) {
            L.marker([lat, lng], { title: `Job #${job.id}`, alt: `Job #${job.id}` }).bindPopup(`
                <strong>#JOB-${escape(job.id)} · ${escape(job.clientName)}</strong><br>
                ${escape(job.serviceAddress)}<br>
                ${escape(job.technician?.name || 'Unassigned')}<br>${status(job.status)}
                <div class="service-map-popup-action"><a href="${directionsUrl(lat, lng)}" target="_blank" rel="noopener">Get directions<span class="visually-hidden"> (opens in a new tab)</span></a></div>
            `).addTo(pins);
        }
        if (sites.length) fitSites();
        else map.setView(origin, 12);
    }

    function render(jobs, technicians) {
        const counts = Object.fromEntries(Object.keys(labels).map(key => [key, 0]));
        let other = 0;
        for (const job of jobs) {
            if (Object.hasOwn(counts, job.status)) counts[job.status] += 1;
            else other += 1;
        }
        if (other) counts.other = other;
        document.querySelector('#activeJobsCount').textContent = counts['in-progress'] + counts['in-route'];
        document.querySelector('#pendingJobsCount').textContent = counts.pending;
        document.querySelector('#completedJobsCount').textContent = counts.completed;
        document.querySelector('#onDutyTechsCount').textContent = technicians.filter(tech => tech.currentStatus === 'on_duty').length;
        breakdown.innerHTML = Object.entries(counts).map(([key, count]) => `
            <li>${status(key === 'other' ? 'Other' : key)}
                <span class="bar-track" aria-hidden="true"><span data-status="${key}" style="width:${jobs.length ? count / jobs.length * 100 : 0}%"></span></span>
                <strong>${count}</strong>
            </li>`).join('');
        openJobs = jobs.filter(job => ['pending', 'in-route', 'in-progress', 'paused'].includes(job.status));
        renderQueue();
        renderMap(openJobs);
        DispatchBoard.render(jobs);
        updated.textContent = `Updated ${formatTime.format(new Date())}`;
    }

    async function load() {
        if (busy) return;
        busy = true;
        refresh.disabled = true;
        try {
            const [jobs, technicians] = await Promise.all([
                request('/api/v1/admin/jobs'), request('/api/v1/admin/users/technicians'),
            ]);
            if (!Array.isArray(jobs) || !Array.isArray(technicians)) throw new Error('Unexpected dispatch response');
            render(jobs, technicians);
            error.hidden = true;
        } catch {
            error.hidden = false;
            error.textContent = openJobs ? 'Could not refresh. The last successful results are still shown.' : 'Could not load dispatch data. Check your connection or sign in again, then refresh.';
            if (!openJobs) {
                tbody.innerHTML = rowMessage(5, 'Open job data is unavailable.');
                DispatchBoard.showUnavailable();
                breakdown.innerHTML = '<li>Unavailable</li>';
            }
        } finally {
            busy = false;
            refresh.disabled = false;
        }
    }

    search.addEventListener('input', renderQueue);
    refresh.addEventListener('click', load);
    load();
    window.addEventListener('dispatch-updated', load);
    setInterval(() => { if (!document.hidden) load(); }, 15000);
})();
