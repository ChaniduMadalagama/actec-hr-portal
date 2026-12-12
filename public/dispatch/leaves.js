(() => {
    const { escape, rowMessage, request } = Dispatch;
    const table = document.querySelector('#leaves-body');
    const filter = document.querySelector('#leave-status');
    const refresh = document.querySelector('#reload-leaves');
    const error = document.querySelector('#leave-error');
    const notice = document.querySelector('#leave-notice');
    const dialog = document.querySelector('#leave-review');
    const confirm = document.querySelector('#confirm-leave-review');
    const reviewError = document.querySelector('#leave-review-error');
    let leaves = [];
    let review;

    function render() {
        const records = leaves.filter(leave => !filter.value || leave.status === filter.value);
        table.innerHTML = records.length ? records.map(leave => {
            const status = { approved: 'Approved', rejected: 'Rejected', pending: 'Pending' }[leave.status] || 'Unknown';
            const dates = leave.start_date === leave.end_date ? leave.start_date : `${leave.start_date} – ${leave.end_date}`;
            return `<tr><td><strong>${escape(leave.user?.name || 'Unknown technician')}</strong></td>
                <td>${escape(leave.leave_type)}</td><td>${escape(dates)}</td><td>${escape(leave.reason || '—')}</td>
                <td>${status}</td><td>${leave.status === 'pending' ? `
                    <div class="actions"><button class="button" type="button" data-leave="${escape(leave.id)}" data-decision="approved">Approve</button>
                    <button class="button" type="button" data-leave="${escape(leave.id)}" data-decision="rejected">Reject</button></div>` : '—'}</td></tr>`;
        }).join('') : rowMessage(6, 'No matching leave requests.');
    }

    async function load() {
        refresh.disabled = true;
        error.hidden = true;
        try {
            const result = await request('/api/v1/admin/leaves');
            leaves = result.leaves;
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
        document.querySelector('#leave-review-context').textContent = leave.user?.name || 'Technician';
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
    load();
})();
