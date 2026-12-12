(() => {
    const labels = {
        pending: 'Pending',
        'in-route': 'En route',
        'in-progress': 'In progress',
        paused: 'Paused',
        completed: 'Completed',
        cancelled: 'Cancelled',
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
    const date = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeZone: 'Asia/Colombo' });
    const time = new Intl.DateTimeFormat(undefined, { timeStyle: 'short', timeZone: 'Asia/Colombo' });
    const scheduleInput = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Colombo', dateStyle: 'short', timeStyle: 'short',
    });
    const toScheduleInput = value => value && !Number.isNaN(value.getTime())
        ? scheduleInput.format(value).replace(' ', 'T') : '';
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

    function confirmAction({title, message, label, danger = false, items = []}) {
        const dialog = document.getElementById('dispatch-confirmation');
        document.getElementById('dispatch-confirmation-title').textContent = title;
        document.getElementById('dispatch-confirmation-message').textContent = message;
        const list = document.getElementById('dispatch-confirmation-items');
        list.replaceChildren(...items.map(item => {
            const entry = document.createElement('li');
            entry.textContent = item;
            return entry;
        }));
        list.hidden = !items.length;
        const action = document.getElementById('dispatch-confirmation-action');
        action.textContent = label;
        action.classList.toggle('danger', danger);
        dialog.returnValue = '';
        return new Promise(resolve => {
            dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
            dialog.showModal();
        });
    }

    async function saveStaffing(url, options, data) {
        const send = payload => fetch(url, { ...options, body: JSON.stringify(payload) });
        const response = await send(data);
        if (response.status !== 409) return response;
        const conflicts = (await response.clone().json()).staffingConflicts;
        if (!Array.isArray(conflicts)) return response;
        if (!await confirmAction({
            title: 'Staffing conflicts',
            message: 'Review these commitments before saving.',
            label: 'Save anyway',
            items: conflicts,
        })) return null;
        return send({ ...data, confirm_conflicts: true });
    }

    window.Dispatch = { labels, escape, status, matches, schedule, toScheduleInput, request, rowMessage, openDialog, saveStaffing, confirmAction };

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
