@extends('layouts.dispatch')

@section('title', 'Technicians')
@section('admin-utilities', '1')

@section('header-actions')
<button type="button" class="button primary" onclick="openModal()">+ Register technician</button>
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Technicians', 'description' => 'Manage technician accounts, duty status and credentials.'])
<div class="message" id="load-error" hidden><span role="status">Could not load technicians.</span> <button class="button" type="button" onclick="loadTechnicians()">Retry</button></div>

<dl class="metrics panel metrics-three" aria-label="Summary">
    <div><dt>Technicians</dt><dd id="totalTechsCount">–</dd></div>
    <div><dt>On duty</dt><dd id="activeTechsCount">–</dd></div>
    <div><dt>Off duty</dt><dd id="offlineTechsCount">–</dd></div>
</dl>

<!-- Technician Directory Table -->
<div class="panel rounded-lg overflow-hidden">
    <div class="toolbar">@include('dispatch.search', ['label' => 'Search technicians', 'placeholder' => 'Name, email or username…'])</div>
    <div class="table-scroll admin-table-scroll" tabindex="0" role="region" aria-label="Table results">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant">
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Name</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Email</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Username</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Live Status</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="techsTableBody" class="divide-y divide-outline-variant">
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center text-outline">Loading technicians…</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Registration Modal Overlay -->
<dialog id="registrationModal" class="admin-dialog" aria-labelledby="formTitle">
    <!-- Form View -->
    <div class="dialog-content w-full max-w-lg rounded-lg overflow-hidden" id="formView">
        <div class="dialog-heading border-b border-outline-variant flex justify-between items-center bg-surface-container-low">
            <div>
                <h2 id="formTitle" class="text-headline-sm font-bold text-on-surface">Register New Technician</h2>
                <p class="text-body-sm text-on-surface-variant">Set up a technician account and generate temporary credentials.</p>
            </div>
            <button class="p-2 hover:bg-white/10 rounded-md text-on-surface transition-colors" onclick="closeModal()" aria-label="Close">
                <span aria-hidden="true" class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form class="dialog-body space-y-4" id="techForm" onsubmit="handleRegistration(event)">
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block" for="fullName">Full name</label>
                <input name="fullName" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="fullName" placeholder="e.g. Michael Finn" required type="text" />
            </div>
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block" for="usernameInput">Username</label>
                <input name="usernameInput" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="usernameInput" placeholder="e.g. m_finn" required type="text" />
            </div>
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block" for="email">Email address</label>
                <input name="email" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="email" placeholder="m.finn@logiflow.com" required type="email" />
            </div>
            <div class="pt-6 border-t border-outline-variant flex justify-end gap-4">
                <button class="px-4 py-2.5 font-bold text-on-surface-variant hover:bg-white/5 rounded-lg transition-colors" onclick="closeModal()" type="button">Cancel</button>
                <button class="px-6 py-2.5 bg-secondary text-on-secondary font-bold rounded-lg hover:brightness-105 active:scale-95" type="submit">Create Profile</button>
            </div>
        </form>
    </div>

    <!-- Success View (Hidden initially) -->
    <div class="hidden dialog-content w-full max-w-lg rounded-lg overflow-hidden" id="successView">
        <div class="p-8 text-center bg-emerald-950/20 border-b border-outline-variant">
            <div class="w-16 h-16 bg-emerald-500/10 text-emerald-800 rounded-md flex items-center justify-center mx-auto mb-4 border-2 border-emerald-500/30">
                <span aria-hidden="true" class="material-symbols-outlined text-[32px]">check_circle</span>
            </div>
            <h2 class="text-headline-md font-bold text-on-surface" id="successTitle" tabindex="-1">Registration Successful</h2>
            <p class="text-body-md text-on-surface-variant mt-2">Account details for <span class="font-bold text-on-surface" id="displayTechName">Michael Finn</span></p>
        </div>
        <div class="dialog-body space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="p-4 bg-surface-container-low rounded-lg border border-outline-variant">
                    <p class="text-label-caps text-on-surface-variant mb-1">USERNAME</p>
                    <p class="text-secondary text-base" id="genUsername">@m_finn</p>
                </div>
                <div class="p-4 bg-surface-container-low rounded-lg border border-outline-variant">
                    <p class="text-label-caps text-on-surface-variant mb-1">PASSWORD</p>
                    <p class="text-on-surface text-base" id="genPassword">LF-772-XT9</p>
                </div>
            </div>
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block">INVITATION TEMPLATE</label>
                <div class="p-4 bg-surface-container-low border border-outline-variant rounded-lg text-body-sm text-on-surface-variant italic leading-relaxed" id="invitationTemplateText">
                </div>
            </div>
            <button class="w-full py-3 bg-surface-container-low border border-outline-variant rounded-lg text-on-surface font-bold hover:bg-white/10 transition-colors" onclick="closeModal()">Done</button>
        </div>
    </div>
</dialog>
@endsection

@section('scripts')
<script>
    function openModal() {
        document.getElementById('formView').classList.remove('hidden');
        document.getElementById('successView').classList.add('hidden');
        const modal = document.getElementById('registrationModal');
        modal.setAttribute('aria-labelledby', 'formTitle');
        Dispatch.openDialog('registrationModal');
        document.getElementById('fullName').focus();
    }

    function closeModal() {
        document.getElementById('registrationModal').close();
        document.getElementById('techForm').reset();
        loadTechnicians(); // Refresh list on modal close
    }

    async function loadTechnicians() {
        const error = document.getElementById('load-error');
        error.hidden = true;
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/users/technicians', {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json'
                }
            });
            if (!response.ok) throw new Error("List request failed");
            const techs = await response.json();
            if (response.ok) {
                renderTechs(techs);
            }
        } catch (err) {
            console.error('Error loading technicians:', err);
            error.hidden = false;
            document.getElementById('techsTableBody').innerHTML = Dispatch.rowMessage(5, 'Data unavailable.');
        }
    }

    function renderTechs(techs) {
        // Stats
        document.getElementById('totalTechsCount').innerText = techs.length;
        document.getElementById('activeTechsCount').innerText = techs.filter(t => t.currentStatus === 'on_duty').length;
        document.getElementById('offlineTechsCount').innerText = techs.filter(t => t.currentStatus === 'off_duty').length;

        // Table Body
        const tbody = document.getElementById('techsTableBody');
        if (techs.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-6 py-8 text-center text-outline">No technicians registered.</td></tr>`;
            return;
        }

        tbody.innerHTML = techs.map(tech => {
            const statusBadge = tech.currentStatus === 'on_duty'
                ? `<span class="inline-flex items-center px-3 py-1 bg-emerald-500/10 text-emerald-800 rounded-md text-[11px] font-bold border border-emerald-500/20"><span class="status-dot bg-emerald-400"></span>On duty</span>`
                : `<span class="inline-flex items-center px-3 py-1 bg-surface-container-low text-on-surface-variant rounded-md text-[11px] font-bold border border-outline-variant"><span class="status-dot bg-gray-400"></span>Off duty</span>`;

            const initials = tech.name.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();

            return `
                <tr class="hover:bg-white/[0.02] transition-colors group">
                    <td class="px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-surface-container-low flex items-center justify-center border border-outline-variant font-bold text-primary group-hover:scale-105 transition-transform">
                                ${initials}
                            </div>
                            <span class="font-semibold text-on-surface text-body-md">${escapeHtml(tech.name)}</span>
                        </div>
                    </td>
                    <td class="px-6 py-5 text-body-sm text-on-surface-variant">${escapeHtml(tech.email)}</td>
                    <td class="px-6 py-5 text-body-sm text-secondary">@${escapeHtml(tech.username)}</td>
                    <td class="px-6 py-5">${statusBadge}</td>
                    <td class="px-6 py-5 text-right">
                        <button onclick="handlePasswordReset(${tech.id}, ${escapeHtml(JSON.stringify(tech.name))})" class="px-3 py-1.5 border border-outline-variant hover:border-secondary hover:text-secondary rounded-lg font-semibold text-xs transition-colors text-on-surface">
                            Reset Password
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function handlePasswordReset(techId, techName) {
        if (!confirm(`Are you sure you want to reset the password for ${techName}?`)) return;

        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch(`/api/v1/admin/users/${techId}/reset-password`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json'
                }
            });
            const data = await response.json();
            if (response.ok) {
                // Populate Success modal for Password Reset
                document.getElementById('successTitle').innerText = 'Password Reset Successful';
                document.getElementById('displayTechName').innerText = techName;
                document.getElementById('genUsername').innerText = `@${data.username}`;
                document.getElementById('genPassword').innerText = data.password;

                const template = `Hello ${techName},\nYour LogiFlow Dispatch portal credentials have been reset.\n\nUsername: @${data.username}\nNew Password: ${data.password}\n\nLogin: http://127.0.0.1:8000/login`;
                document.getElementById('invitationTemplateText').innerText = template;

                // Show Success View Modal
                document.getElementById('formView').classList.add('hidden');
                document.getElementById('successView').classList.remove('hidden');
                document.getElementById('registrationModal').setAttribute('aria-labelledby', 'successTitle');
                Dispatch.openDialog('registrationModal');
                document.getElementById('successTitle').focus();
            } else {
                alert(data.message || 'Failed to reset password.');
            }
        } catch (err) {
            console.error(err);
            alert('Server error resetting password.');
        }
    }

    async function handleRegistration(event) {
        event.preventDefault();
        const token = localStorage.getItem('api_token');
        const submitBtn = event.target.querySelector('button[type="submit"]');
        submitBtn.innerHTML = '<span aria-hidden="true" class="material-symbols-outlined animate-spin text-sm">sync</span> Registering...';
        submitBtn.disabled = true;

        const name = document.getElementById('fullName').value;
        const username = document.getElementById('usernameInput').value;
        const email = document.getElementById('email').value;

        try {
            const response = await fetch('/api/v1/admin/users/register', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ name, email, username })
            });

            const data = await response.json();
            if (response.ok) {
                // Populate Success modal
                document.getElementById('successTitle').innerText = 'Registration Successful';
                document.getElementById('displayTechName').innerText = name;
                document.getElementById('genUsername').innerText = `@${data.username}`;
                document.getElementById('genPassword').innerText = data.password;

                const template = `Hello ${name},\nWelcome to the fleet. Your LogiFlow Dispatch portal credentials have been initialized.\n\nUsername: @${data.username}\nTemporary Password: ${data.password}\n\nLogin: http://127.0.0.1:8000/login`;
                document.getElementById('invitationTemplateText').innerText = template;

                // Toggle views in modal
                document.getElementById('formView').classList.add('hidden');
                document.getElementById('successView').classList.remove('hidden');
                document.getElementById('registrationModal').setAttribute('aria-labelledby', 'successTitle');
                Dispatch.openDialog('registrationModal');
                document.getElementById('successTitle').focus();
            } else {
                alert(data.message || 'Registration failed.');
            }
        } catch (err) {
            console.error('Registration error:', err);
            alert('Server error registering user.');
        } finally {
            submitBtn.innerHTML = 'Create Profile';
            submitBtn.disabled = false;
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // Search filter for table via global search input
    document.getElementById('globalSearchInput').addEventListener('input', (e) => {
        const val = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#techsTableBody tr');
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(val) ? '' : 'none';
        });
    });

    // Initial load
    loadTechnicians();
</script>
@endsection
