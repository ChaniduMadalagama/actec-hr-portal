(() => {
    const { escape, rowMessage, request } = Dispatch;
    const table = document.querySelector('#leaves-body');
    const filter = document.querySelector('#leave-status');
    const search = document.querySelector('#globalSearchInput');
    const refresh = document.querySelector('#reload-leaves');
    const error = document.querySelector('#leave-error');
    const notice = document.querySelector('#leave-notice');
    const dialog = document.querySelector('#leave-review');
    const confirm = document.querySelector('#confirm-leave-review');
    const reviewError = document.querySelector('#leave-review-error');
    let leaves = [];
    let review;

    const statusPills = {
        approved: '<span class="pill pill-success">Approved</span>',
        rejected: '<span class="pill pill-danger">Rejected</span>',
        pending: '<span class="pill pill-warning">Pending</span>',
    };

    function initials(name) {
        const parts = String(name || 'T').trim().split(/\s+/);
        return parts.length >= 2
            ? (parts[0][0] + parts[1][0]).toUpperCase()
            : parts[0].substring(0, 2).toUpperCase();
    }

    function capitalize(str) {
        const text = String(str || '').trim();
        return text ? text.charAt(0).toUpperCase() + text.slice(1) : 'Leave';
    }

    function updateSummary() {
        const pending = leaves.filter(l => l.status === 'pending').length;
        const approved = leaves.filter(l => l.status === 'approved').length;
        const rejected = leaves.filter(l => l.status === 'rejected').length;
        document.querySelector('#leave-pending-count').textContent = pending;
        document.querySelector('#leave-approved-count').textContent = approved;
        document.querySelector('#leave-rejected-count').textContent = rejected;
        document.querySelector('#leave-total-count').textContent = leaves.length;
    }

    function render() {
        updateSummary();
        const query = (search?.value || '').trim().toLowerCase();
        const records = leaves.filter(leave => {
            if (filter.value && leave.status !== filter.value) return false;
            if (!query) return true;
            const name = (leave.user?.name || '').toLowerCase();
            const reason = (leave.reason || '').toLowerCase();
            const type = (leave.leave_type || '').toLowerCase();
            return name.includes(query) || reason.includes(query) || type.includes(query);
        });

        notice.textContent = `Showing ${records.length} of ${leaves.length} requests`;

        table.innerHTML = records.length ? records.map(leave => {
            const techName = leave.user?.name || 'Unknown technician';
            const statusHtml = statusPills[leave.status] || '<span class="pill pill-neutral">Unknown</span>';
            const dates = leave.start_date === leave.end_date ? leave.start_date : `${leave.start_date} – ${leave.end_date}`;
            return `<tr>
                <td>
                    <div class="tech-cell">
                        <div class="avatar-badge" aria-hidden="true">${escape(initials(techName))}</div>
                        <div class="tech-meta"><strong>${escape(techName)}</strong></div>
                    </div>
                </td>
                <td class="nowrap"><span class="pill pill-neutral">${escape(capitalize(leave.leave_type))}</span></td>
                <td class="nowrap">${escape(dates)}</td>
                <td>${escape(leave.reason || '—')}</td>
                <td>${statusHtml}</td>
                <td class="num-col">${leave.status === 'pending' ? `
                    <div class="actions" style="justify-content: flex-end;">
                        <button class="button primary" type="button" data-leave="${escape(leave.id)}" data-decision="approved">Approve</button>
                        <button class="button" type="button" data-leave="${escape(leave.id)}" data-decision="rejected">Reject</button>
                    </div>` : '<span class="secondary">Reviewed</span>'}
                </td>
            </tr>`;
        }).join('') : rowMessage(6, 'No matching leave requests.');
    }

    async function load() {
        refresh.disabled = true;
        error.hidden = true;
        try {
            const result = await request('/api/v1/admin/leaves');
            leaves = result.leaves || [];
            render();
        } catch {
            error.textContent = 'Could not load leave requests. Try refreshing.';
            error.hidden = false;
            table.innerHTML = rowMessage(6, 'Leave requests are unavailable.');
        } finally {
            refresh.disabled = false;
        }
    }

    table.addEventListener('click', event => {
        const button = event.target.closest('[data-leave]');
        if (!button) return;
        const leave = leaves.find(entry => String(entry.id) === button.dataset.leave);
        if (!leave) return;
        const decision = button.dataset.decision;
        review = { leave, decision };
        const action = decision === 'approved' ? 'Approve' : 'Reject';
        document.querySelector('#leave-review-title').textContent = `${action} leave request?`;
        document.querySelector('#leave-review-context').textContent =
            `${leave.user?.name || 'Technician'} · ${capitalize(leave.leave_type)} (${leave.start_date} – ${leave.end_date})`;
        confirm.textContent = decision === 'approved' ? 'Approve leave' : 'Reject leave';
        confirm.classList.toggle('danger', decision === 'rejected');
        reviewError.hidden = true;
        dialog.showModal();
    });

    confirm.addEventListener('click', async () => {
        if (!review) return;
        const { leave, decision } = review;
        confirm.disabled = true;
        reviewError.hidden = true;
        try {
            const response = await fetch(`/api/v1/admin/leaves/${encodeURIComponent(leave.id)}/status`, {
                method: 'POST',
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ status: decision }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Could not review the request.');
            leave.status = result.leave.status;
            render();
            notice.textContent = result.message;
            dialog.close();
        } catch (err) {
            reviewError.textContent = err.message;
            reviewError.hidden = false;
        } finally {
            confirm.disabled = false;
        }
    });

    refresh.addEventListener('click', load);
    filter.addEventListener('change', render);
    if (search) search.addEventListener('input', render);
    load();
})();
