(() => {
    const { escape, request, rowMessage, openDialog } = Dispatch;
    const endpoint = '/api/v1/admin/users/admins';
    const body = document.querySelector('#admins-body');
    const listError = document.querySelector('#admins-error');
    const listStatus = document.querySelector('#admins-status');
    const add = document.querySelector('#add-admin');
    const refresh = document.querySelector('#reload-admins');
    const create = document.querySelector('#create-admin');
    const form = document.querySelector('#create-admin-form');
    const submit = form.querySelector('[type="submit"]');
    const error = document.querySelector('#create-admin-error');
    const credentials = document.querySelector('#admin-credentials');
    const username = document.querySelector('#new-admin-username');
    const password = document.querySelector('#new-admin-password');
    const feedback = document.querySelector('#credential-feedback');

    async function load() {
        refresh.disabled = true;
        listError.hidden = true;
        try {
            const accounts = await request(endpoint);
            body.innerHTML = accounts.length ? accounts.map(account => `
                <tr><td><strong>${escape(account.name)}</strong></td><td>${escape(account.username)}</td><td>${escape(account.email)}</td></tr>
            `).join('') : rowMessage(3, 'No administrators found.');
            listStatus.textContent = `${accounts.length} ${accounts.length === 1 ? 'administrator' : 'administrators'}`;
        } catch {
            listError.textContent = 'Could not load administrators. Check your access or try refreshing.';
            listError.hidden = false;
            body.innerHTML = rowMessage(3, 'Administrator accounts unavailable.');
            listStatus.textContent = '';
        } finally {
            refresh.disabled = false;
        }
    }

    add.addEventListener('click', () => {
        form.reset();
        error.hidden = true;
        openDialog('create-admin');
    });
    refresh.addEventListener('click', load);
    document.querySelector('#back-from-admin-form').addEventListener('click', () => create.close());
    create.addEventListener('cancel', event => {
        if (submit.disabled) event.preventDefault();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        const data = Object.fromEntries([...new FormData(form)].map(([key, value]) => [key, value.trim()]));
        const closeControls = [...create.querySelectorAll('button[aria-label="Close"], #back-from-admin-form')];
        submit.disabled = true;
        closeControls.forEach(button => button.disabled = true);
        submit.textContent = 'Creating…';
        error.hidden = true;
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(data),
            });
            const result = await response.json();
            if (!response.ok) {
                const [field, messages] = Object.entries(result.errors ?? {})[0] ?? [];
                if (field) form.elements.namedItem(field)?.focus();
                throw new Error(messages?.[0] || result.message || 'Could not create the administrator.');
            }
            username.value = result.admin.username;
            password.value = result.initialPassword;
            feedback.textContent = '';
            create.close();
            openDialog('admin-credentials');
            await load();
        } catch (failure) {
            error.textContent = failure.message || 'Could not create the administrator.';
            error.hidden = false;
        } finally {
            submit.disabled = false;
            closeControls.forEach(button => button.disabled = false);
            submit.textContent = 'Create administrator';
        }
    });

    document.querySelector('#copy-admin-credentials').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(`Username: ${username.value}\nInitial password: ${password.value}`);
            feedback.textContent = 'Credentials copied.';
        } catch {
            password.focus();
            password.select();
            feedback.textContent = 'Select and copy the username and password manually.';
        }
    });

    credentials.addEventListener('close', () => {
        username.value = '';
        password.value = '';
        feedback.textContent = '';
        add.focus();
    });

    load();
})();
