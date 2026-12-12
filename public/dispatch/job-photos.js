(() => {
    const dialog = document.querySelector('#job-photos-dialog');
    const title = document.querySelector('#job-photos-title');
    const status = document.querySelector('#job-photos-status');
    const grid = document.querySelector('#job-photo-grid');
    const objectUrls = [];
    let controller;

    function reset() {
        controller?.abort();
        for (const url of objectUrls.splice(0)) URL.revokeObjectURL(url);
        grid.replaceChildren();
    }

    dialog.addEventListener('close', reset);
    document.querySelector('#jobsTableBody').addEventListener('click', async event => {
        const button = event.target.closest('[data-photo-job]');
        if (!button) return;

        reset();
        controller = new AbortController();
        const { signal } = controller;
        const jobId = encodeURIComponent(button.dataset.photoJob);
        const endpoint = `/api/v1/admin/jobs/${jobId}/photos`;
        title.textContent = `Photos for job #${button.dataset.photoJob}`;
        status.textContent = 'Loading photos…';
        dialog.showModal();

        try {
            const { photos } = await Dispatch.request(endpoint, 'GET', signal);
            if (signal.aborted) return;
            status.textContent = photos.length ? `${photos.length} ${photos.length === 1 ? 'photo' : 'photos'}` : 'No photos have been uploaded for this job.';
            for (const photo of photos) {
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = 'Open full image';
                link.hidden = true;
                const image = document.createElement('img');
                image.alt = 'Job photo' + (photo.uploadedBy ? ` by ${photo.uploadedBy}` : '');
                image.hidden = true;
                const caption = document.createElement('p');
                caption.className = 'secondary';
                const date = photo.uploadedAt ? new Date(photo.uploadedAt).toLocaleString() : '';
                caption.textContent = [photo.uploadedBy, date].filter(Boolean).join(' · ') || 'Job photo';
                link.append(image);
                item.append(link, caption);
                grid.append(item);

                try {
                    const response = await fetch(`${endpoint}/${encodeURIComponent(photo.id)}`, {
                        signal,
                        headers: { Authorization: `Bearer ${localStorage.getItem('api_token')}` },
                    });
                    if (!response.ok) throw new Error('Photo unavailable');
                    const blob = await response.blob();
                    if (signal.aborted) return;
                    const url = URL.createObjectURL(blob);
                    objectUrls.push(url);
                    link.href = url;
                    image.src = url;
                    link.hidden = image.hidden = false;
                } catch {
                    if (signal.aborted) return;
                    caption.textContent += ' · Image unavailable';
                }
            }
        } catch {
            if (!signal.aborted) status.textContent = 'Could not load photos. Close and reopen to retry.';
        }
    });
})();
