(() => {
    const correction = document.querySelector('#dispatch-correction');
    const form = document.querySelector('#dispatch-correction-form');
    const fields = document.querySelector('#dispatch-correction-fields');
    const correctionError = document.querySelector('#dispatch-correction-error');
    const save = form.querySelector('[type="submit"]');
    const { request } = Dispatch;
    let managedJob;
    let onSaved;
    let optionsRequest;

    document.querySelector('#close-dispatch-correction').addEventListener('click', () => correction.close());
    correction.addEventListener('close', () => optionsRequest?.abort());
    function updateCorrectionAction() {
        const cancelling = form.elements.action.value === 'cancel';
        fields.hidden = fields.disabled = cancelling;
        document.getElementById('dispatch-cancel-help').hidden = !cancelling;
        save.classList.toggle('danger', cancelling);
        save.textContent = cancelling ? 'Cancel job' : 'Save changes';
    }
    form.elements.action.addEventListener('change', updateCorrectionAction);

    window.openDispatchCorrection = async (job, afterSave) => {
        managedJob = job;
        onSaved = afterSave;
        form.reset();
        updateCorrectionAction();
        save.disabled = true;
        correctionError.hidden = true;
        document.querySelector('#dispatch-correction-title').textContent = `Manage job #${managedJob.id}`;
        document.querySelector('#dispatch-correction-context').textContent = managedJob.clientName || managedJob.serviceAddress || '';
        const scheduled = new Date(managedJob.scheduledAt);
        form.elements.scheduledAt.value = Dispatch.toScheduleInput(managedJob.scheduledAt ? scheduled : null);
        form.elements.assignment.replaceChildren(new Option('Loading assignments…', ''));
        correction.showModal();
        optionsRequest?.abort();
        optionsRequest = new AbortController();
        const {signal} = optionsRequest;
        try {
            const [technicians, teams] = await Promise.all([
                request('/api/v1/admin/users/technicians', 'GET', signal),
                request('/api/v1/admin/teams', 'GET', signal),
            ]);
            if (signal.aborted) return;
            form.elements.assignment.replaceChildren(new Option('Unassigned', ''),
                ...technicians.map(item => new Option(item.name, `tech:${item.id}`)),
                ...teams.map(item => new Option(`Team · ${item.name}`, `team:${item.id}`)));
            form.elements.assignment.value = managedJob.teamId ? `team:${managedJob.teamId}`
                : managedJob.assignedTo ? `tech:${managedJob.assignedTo}` : '';
            save.disabled = false;
        } catch {
            if (signal.aborted) return;
            correctionError.textContent = 'Could not load assignments. Close and reopen to retry.';
            correctionError.hidden = false;
        }
    };

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (save.disabled) return;
        const action = form.elements.action.value;
        const [type, id] = form.elements.assignment.value.split(':');
        const body = {action, reason: form.elements.reason.value.trim()};
        if (action === 'update') Object.assign(body, {
            scheduledAt: form.elements.scheduledAt.value + ':00+05:30',
            assignedTo: type === 'tech' ? Number(id) : null,
            teamId: type === 'team' ? Number(id) : null,
        });
        save.disabled = true;
        correctionError.hidden = true;
        save.textContent = action === 'cancel' ? 'Cancelling…' : 'Saving…';
        try {
            const response = await Dispatch.saveStaffing(`/api/v1/admin/jobs/${managedJob.id}/dispatch`, {
                method: 'PATCH',
                headers: {Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json', 'Content-Type': 'application/json'},
            }, body);
            if (!response) return;
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Could not save the change.');
            Object.assign(managedJob, result.data ?? result);
            correction.close();
            onSaved?.(managedJob);
        } catch (error) {
            correctionError.textContent = error.message;
            correctionError.hidden = false;
        } finally {
            updateCorrectionAction();
            save.disabled = false;
        }
    });

})();
