(() => {
    const { escape, request, schedule, status } = Dispatch;
    const zone = 'Asia/Colombo';
    const dayKey = new Intl.DateTimeFormat('sv-SE', { timeZone: zone, dateStyle: 'short' });
    const longDay = new Intl.DateTimeFormat(undefined, { timeZone: zone, dateStyle: 'full' });
    const timestamp = new Intl.DateTimeFormat(undefined, { timeZone: zone, dateStyle: 'medium', timeStyle: 'short' });
    const results = document.getElementById('board-results');
    const resultCount = document.getElementById('board-result-count');
    const date = document.getElementById('board-date');
    const group = document.getElementById('board-group');
    const dialog = document.getElementById('board-job-dialog');
    const details = document.getElementById('board-job-body');
    const photos = document.getElementById('board-job-photos');
    const manage = document.getElementById('board-manage-job');
    const viewButtons = [...document.querySelectorAll('[data-board-view]')];
    const issueButtons = [...document.querySelectorAll('[data-board-issue]')];
    const issueLabels = { overdue: 'Overdue', unassigned: 'Unassigned', unaccepted: 'Awaiting acceptance' };
    let jobs;
    let view = 'attention';
    let issue = 'all';
    let activeJob;
    let detailRequest;
    let signature;
    let lastToday = dayKey.format(new Date());
    date.value = lastToday;

    function scheduled(job) {
        const time = job.scheduledAt ? Date.parse(job.scheduledAt) : NaN;
        return Number.isFinite(time) ? time : null;
    }

    const assigned = job => Boolean(job.assignedTo || job.teamId || job.technician || job.team);
    const assignee = job => [job.team?.name, job.technician?.name].filter(Boolean).join(' · ') || (assigned(job) ? 'Assigned' : 'Unassigned');

    function issueKeys(job, now, today) {
        if (!['pending', 'in-route'].includes(job.status)) return [];
        const time = scheduled(job);
        if (time !== null && dayKey.format(time) > today) return [];
        const keys = [];
        if (time !== null && time < now) keys.push('overdue');
        if (!assigned(job)) keys.push('unassigned');
        else if (job.status === 'pending' && !job.acceptedAt) keys.push('unaccepted');
        return keys;
    }

    function row(job, issues = []) {
        return `<article class="board-row" aria-label="Job #${escape(job.id)}">
            <div class="board-client"><strong>${escape(job.clientName || 'Unknown client')}</strong>
                <span class="secondary">#JOB-${escape(job.id)}${job.serviceAddress ? ` · ${escape(job.serviceAddress)}` : ''}</span></div>
            <div>${escape(assignee(job))}
                <span class="secondary">${status(job.status)}</span>
                ${job.acceptedAt ? `<span class="secondary">Accepted${job.acceptedBy ? ` by ${escape(job.acceptedBy)}` : ''}</span>` : ''}</div>
            <div class="schedule">${schedule(job.scheduledAt)}</div>
            <div class="board-issues">${issues.map(key => `<span class="board-issue ${key}">${issueLabels[key]}</span>`).join('')}</div>
            <button class="button board-open" type="button" data-board-job="${escape(job.id)}" aria-label="Open job #${escape(job.id)}">Open job</button>
        </article>`;
    }

    function render(records = jobs) {
        jobs = records;
        if (!jobs) return;
        const now = Date.now();
        const today = dayKey.format(now);
        if (today !== lastToday) {
            if (date.value === lastToday) date.value = today;
            lastToday = today;
        }
        document.getElementById('dispatch-board-day').textContent = `${longDay.format(now)} · Sri Lanka time`;
        const work = jobs.map(job => ({ job, issues: issueKeys(job, now, today) }));
        const flagged = work.filter(record => record.issues.length > 0);
        document.getElementById('attention-count').textContent = flagged.length;
        for (const key of Object.keys(issueLabels)) {
            document.getElementById(`${key}-count`).textContent = flagged.filter(record => record.issues.includes(key)).length;
        }
        const ordered = (a, b) => (scheduled(a.job) ?? Infinity) - (scheduled(b.job) ?? Infinity) || a.job.id - b.job.id;
        const selected = view === 'attention'
            ? flagged.filter(record => issue === 'all' || record.issues.includes(issue)).sort(ordered)
            : work.filter(({job}) => job.status !== 'cancelled' && scheduled(job) !== null && dayKey.format(scheduled(job)) === date.value).sort(ordered);
        const markup = !selected.length
            ? `<p class="board-message">${view === 'attention' ? 'No jobs match these attention filters.' : 'No jobs scheduled for this date.'}</p>`
            : view === 'schedule' && group.value === 'assignment'
            ? groupedSchedule(selected)
            : selected.map(({job, issues}) => row(job, issues)).join('');
        if (signature !== markup) {
            const focusedJob = results.contains(document.activeElement) ? document.activeElement.dataset.boardJob : null;
            results.innerHTML = markup;
            signature = markup;
            if (focusedJob) {
                [...results.querySelectorAll('[data-board-job]')].find(button => button.dataset.boardJob === focusedJob)?.focus();
            }
        }
        const message = view === 'schedule' ? `${selected.length} scheduled` : `${selected.length} ${selected.length === 1 ? 'job' : 'jobs'} requiring attention`;
        if (resultCount.textContent !== message) resultCount.textContent = message;
    }

    function groupedSchedule(records) {
        const buckets = new Map();
        for (const record of records) {
            const key = record.job.teamId ? `team:${record.job.teamId}`
                : record.job.assignedTo ? `technician:${record.job.assignedTo}` : assignee(record.job);
            if (!buckets.has(key)) buckets.set(key, { name: assignee(record.job), jobs: [] });
            buckets.get(key).jobs.push(record);
        }
        return [...buckets.values()].map(bucket => `<section class="board-group">
            <h3 class="board-group-heading">${escape(bucket.name)}</h3>
            ${bucket.jobs.map(({job, issues}) => row(job, issues)).join('')}
        </section>`).join('');
    }

    function renderDetails(job, changes) {
        const events = [];
        if (job.createdAt) events.push({ at: job.createdAt, label: 'Dispatch created' });
        if (job.acceptedAt) events.push({ at: job.acceptedAt, label: 'Job accepted', actor: job.acceptedBy });
        for (const change of changes) events.push({ ...change, label: 'Dispatch updated' });
        for (const log of job.timeLogs ?? []) {
            const actor = log.technician?.name;
            if (log.checkInTime) events.push({ at: log.checkInTime, label: 'Checked in', actor });
            if (log.checkOutTime) {
                const worked = Number(log.totalHours);
                events.push({ at: log.checkOutTime, label: 'Checked out', actor,
                    reason: log.totalHours != null && Number.isFinite(worked) ? `${worked} h worked` : null });
            }
        }
        events.sort((a, b) => Date.parse(b.at) - Date.parse(a.at));
        details.innerHTML = `<dl class="board-job-meta">
            <div><dt>Service address</dt><dd>${escape(job.serviceAddress || 'No address')}</dd></div>
            <div><dt>Assigned to</dt><dd>${escape(assignee(job))}</dd></div>
            <div><dt>Scheduled</dt><dd>${schedule(job.scheduledAt)}</dd></div>
            <div><dt>Status</dt><dd>${status(job.status)}</dd></div>
            <div><dt>Client phone</dt><dd>${escape(job.clientPhone || 'No phone number')}</dd></div>
            <div><dt>Service issue</dt><dd>${escape(job.issueDescription || 'No description')}</dd></div>
        </dl>
        <h3>Job activity</h3>
        ${events.length ? `<ol class="board-timeline">${events.map(event => `<li>
            <time datetime="${escape(event.at)}">${escape(timestamp.format(new Date(event.at)))}</time>
            <strong>${escape(event.label)}</strong>${event.actor ? ` · ${escape(event.actor)}` : ''}
            ${event.reason ? `<div>${escape(event.reason)}</div>` : ''}
        </li>`).join('')}</ol>` : '<p>No activity recorded yet.</p>'}`;
    }

    async function loadDetails(job) {
        activeJob = job;
        manage.hidden = job.status !== 'pending';
        photos.dataset.photoJob = job.id;
        document.getElementById('board-job-title').textContent = `Job #${job.id}`;
        document.getElementById('board-job-context').textContent = job.clientName || '';
        details.replaceChildren();
        const notice = document.createElement('p');
        notice.setAttribute('role', 'status');
        notice.textContent = 'Loading job details…';
        details.append(notice);
        if (!dialog.open) dialog.showModal();
        detailRequest?.abort();
        detailRequest = new AbortController();
        const {signal} = detailRequest;
        try {
            const response = await request(`/api/v1/admin/jobs/${encodeURIComponent(job.id)}/dispatch`, 'GET', signal);
            if (signal.aborted) return;
            Object.assign(activeJob, response.job);
            manage.hidden = activeJob.status !== 'pending';
            renderDetails(activeJob, response.changes);
        } catch {
            if (!signal.aborted) notice.textContent = 'Could not load job details. Close and reopen to retry.';
        }
    }

    results.addEventListener('click', event => {
        const button = event.target.closest('[data-board-job]');
        const job = jobs?.find(record => String(record.id) === button?.dataset.boardJob);
        if (job) loadDetails(job);
    });
    dialog.addEventListener('close', () => detailRequest?.abort());
    manage.addEventListener('click', () => {
        if (!activeJob) return;
        window.openDispatchCorrection(activeJob, updated => {
            jobs = jobs.map(job => job.id === updated.id ? updated : job);
            render();
            loadDetails(updated);
            window.dispatchEvent(new Event('dispatch-updated'));
        });
    });

    for (const button of viewButtons) button.addEventListener('click', () => {
        view = button.dataset.boardView;
        for (const item of viewButtons) item.setAttribute('aria-pressed', item === button);
        document.getElementById('attention-filters').hidden = view !== 'attention';
        document.getElementById('board-schedule-controls').hidden = view !== 'schedule';
        render();
    });
    for (const button of issueButtons) button.addEventListener('click', () => {
        issue = button.dataset.boardIssue;
        for (const item of issueButtons) item.setAttribute('aria-pressed', item === button);
        render();
    });
    for (const control of [date, group]) control.addEventListener('change', renderCurrent);
    function renderCurrent() { render(); }

    document.getElementById('board-today').addEventListener('click', () => {
        date.value = dayKey.format(new Date());
        render();
    });
    window.DispatchBoard = {
        render,
        showUnavailable: () => { results.innerHTML = '<p class="board-message">Dispatch board unavailable. Use Refresh to retry.</p>'; },
    };
})();
