(() => {
    const labels = {
        pending: 'Pending',
        'in-route': 'En route',
        'in-progress': 'In progress',
        paused: 'Paused',
        completed: 'Completed',
    };
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    const status = value => {
        const known = Object.hasOwn(labels, value);
        return `<span class="status" data-status="${known ? value : 'other'}">${escape(known ? labels[value] : value || 'Unknown')}</span>`;
    };
    const matches = (job, query) => [
        job.clientName, job.clientPhone, job.serviceAddress,
        job.technician?.name ?? 'Unassigned', job.id, `#JOB-${job.id}`,
        Object.hasOwn(labels, job.status) ? labels[job.status] : job.status,
    ].some(value => String(value ?? '').toLowerCase().includes(query));
    const date = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' });
    const time = new Intl.DateTimeFormat(undefined, { timeStyle: 'short' });
    const schedule = value => {
        const parsed = new Date(value);
        return value && !Number.isNaN(parsed.getTime())
            ? `${escape(date.format(parsed))}<span class="secondary">${escape(time.format(parsed))}</span>`
            : 'Unscheduled';
    };
    const request = async (path, method = 'GET', signal) => {
        const response = await fetch(path, {
            method,
            signal,
            headers: { Authorization: `Bearer ${localStorage.getItem('api_token')}`, Accept: 'application/json' },
        });
        if (!response.ok) throw new Error(`Request failed (${response.status})`);
        if (method === 'GET') return response.json();
    };
    const rowMessage = (columns, message) => `<tr><td colspan="${columns}" class="table-message">${escape(message)}</td></tr>`;
    function openDialog(id) {
        const dialog = document.getElementById(id);
        if (!dialog.open) dialog.showModal();
    }

    window.Dispatch = { labels, escape, status, matches, schedule, request, rowMessage, openDialog };

    try {
        const profile = JSON.parse(localStorage.getItem('user_profile') || '{}');
        if (profile?.name) document.querySelector('#dispatcherName').textContent = profile.name;
    } catch {
        // Keep the default account label if the cached profile cannot be read.
    }
    document.querySelector('#open-menu').addEventListener('click', () => {
        document.querySelector('#workspace-menu').showModal();
    });
    document.querySelector('#sign-out').addEventListener('click', async event => {
        event.currentTarget.disabled = true;
        try {
            await request('/api/v1/auth/logout', 'POST');
        } catch {
            // Clear the local session even when the server is unavailable.
        } finally {
            localStorage.clear();
            window.location.href = '/login';
        }
    });
})();
