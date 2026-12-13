(() => {
    const { escape, status, matches, schedule, request, rowMessage } = Dispatch;
    const search = document.querySelector('#globalSearchInput');
    const filter = document.querySelector('#job-status');
    const jobType = document.querySelector('#job-type');
    const category = document.querySelector('#job-category');
    const tbody = document.querySelector('#jobsTableBody');
    const results = document.querySelector('#job-results');
    const pagination = document.querySelector('#job-pagination');
    const previous = document.querySelector('#previous-jobs');
    const next = document.querySelector('#next-jobs');
    const retry = document.querySelector('#retry-jobs');
    const error = document.querySelector('#jobs-error');
    const pageSize = 20;
    let jobs = null;
    let page = 1;

    function render() {
        if (!jobs) return;
        const query = search.value.trim().toLowerCase();
        const filtered = jobs.filter(job =>
            (filter.value === 'all' || job.status === filter.value) &&
            (!jobType.value || (job.jobType || 'personal') === jobType.value) &&
            (!category.value || (job.category ?? '').trim().toLowerCase() === category.value) &&
            matches(job, query)
        );
        const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
        page = Math.min(page, pages);
        const start = (page - 1) * pageSize;
        const end = Math.min(start + pageSize, filtered.length);
        previous.disabled = page === 1;
        next.disabled = page === pages;
        pagination.hidden = pages === 1;
        results.textContent = filtered.length ? `${start + 1}–${end} of ${filtered.length} jobs` : '0 jobs';
        tbody.innerHTML = filtered.length ? filtered.slice(start, end).map(job => `
            <tr>
                <td class="record-id">#JOB-${escape(job.id)}<button type="button" class="button job-photo-button" data-photo-job="${escape(job.id)}">Photos</button>${job.status === 'pending' ? `<button type="button" class="button job-photo-button" data-manage-job="${escape(job.id)}">Manage</button>` : ''}</td>
                <td><strong>${escape(job.clientName || 'Unknown client')}</strong><span class="secondary">${escape(job.clientPhone)}</span></td>
                <td class="address">${escape(job.serviceAddress || 'No address')}</td>
                <td>${escape(job.team?.name || job.technician?.name || 'Unassigned')}</td>
                <td class="schedule">${schedule(job.scheduledAt)}</td>
                <td>${status(job.status)}<span class="secondary">${job.jobType === 'subcontract' ? 'Subcontract' : 'Personal'}${job.category?.trim() ? ' · ' + escape(job.category.trim()) : ''}</span></td>
            </tr>`).join('') : rowMessage(6, query || filter.value !== 'all' || jobType.value || category.value ? 'No matching jobs. Change the search or filters.' : 'No service jobs yet.');
    }

    function readLocation() {
        const query = new URLSearchParams(location.search);
        search.value = query.get('q') || '';
        const selection = query.get('status');
        filter.value = Array.from(filter.options).some(option => option.value === selection) ? selection : 'all';
        for (const control of [jobType, category]) {
            const value = query.get(control.name);
            control.value = Array.from(control.options).some(option => option.value === value) ? value : '';
        }
        page = Math.max(1, Number.parseInt(query.get('page'), 10) || 1);
    }

    function updateLocation() {
        render();
        const url = new URL(location.href);
        for (const [key, value] of [['q', search.value.trim()], ['status', filter.value === 'all' ? '' : filter.value], ['type', jobType.value], ['category', category.value], ['page', page > 1 ? page : '']]) {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        history.replaceState(null, '', url);
    }

    async function load() {
        retry.hidden = true;
        error.hidden = true;
        tbody.innerHTML = rowMessage(6, 'Loading jobs…');
        try {
            const records = await request('/api/v1/admin/jobs');
            if (!Array.isArray(records)) throw new Error('Unexpected job response');
            jobs = records;
            const categories = new Map();
            for (const job of jobs) {
                const label = job.category?.trim();
                if (label && !categories.has(label.toLowerCase())) categories.set(label.toLowerCase(), label);
            }
            const options = Array.from(categories).sort((a, b) => a[1].localeCompare(b[1]));
            category.replaceChildren(new Option('All categories', ''),
                ...options.map(([value, label]) => new Option(label, value)));
            readLocation();
            render();
        } catch {
            tbody.innerHTML = rowMessage(6, 'Job data is unavailable.');
            error.hidden = false;
            error.textContent = 'Could not load jobs. Check your connection or sign in again, then retry.';
            retry.hidden = false;
        }
    }

    tbody.addEventListener('click', event => {
        const button = event.target.closest('[data-manage-job]');
        const job = button && jobs?.find(record => String(record.id) === button.dataset.manageJob);
        if (job) window.openDispatchCorrection(job, render);
    });

    for (const control of [search, filter, jobType, category]) control.addEventListener(control === search ? 'input' : 'change', () => {
        page = 1;
        updateLocation();
    });
    previous.addEventListener('click', () => { page -= 1; updateLocation(); });
    next.addEventListener('click', () => { page += 1; updateLocation(); });
    retry.addEventListener('click', load);
    window.addEventListener('popstate', () => { readLocation(); render(); });
    readLocation();
    load();
})();
