@extends('layouts.dispatch')

@section('title', 'Teams')
@section('admin-utilities', '1')

@section('header-actions')
<button type="button" class="button primary" onclick="openModal()">+ New team</button>
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Teams', 'description' => 'Organize technician teams and assign team leads.'])
<div class="message" id="load-error" hidden><span role="status">Could not load teams.</span> <button class="button" type="button" onclick="loadTeams()">Retry</button></div>

<!-- Team Directory Table -->
<div class="panel rounded-lg overflow-hidden">
    <div class="section-heading">
        <h2 class="text-headline-md text-on-surface">Active Teams</h2>
    </div>
    <div class="table-scroll admin-table-scroll" tabindex="0" role="region" aria-label="Table results">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant">
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Team Name</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Members</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Leader</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="teamsTableBody" class="divide-y divide-outline-variant">
                <tr>
                    <td colspan="4" class="px-6 py-8 text-center text-outline">Loading teams…</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Team Modal Overlay -->
<dialog id="teamModal" class="admin-dialog" aria-labelledby="modalTitle">
    <div class="dialog-content w-full max-w-2xl rounded-lg overflow-hidden flex flex-col max-h-[90vh]">
        <div class="dialog-heading border-b border-outline-variant flex justify-between items-center bg-surface-container-low">
            <div>
                <h2 class="text-headline-sm font-bold text-on-surface" id="modalTitle">Create New Team</h2>
                <p class="text-body-sm text-on-surface-variant" id="modalDesc">Assemble a new dispatch unit.</p>
            </div>
            <button class="p-2 hover:bg-white/10 rounded-md text-on-surface transition-colors" onclick="closeModal()" aria-label="Close">
                <span aria-hidden="true" class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="overflow-y-auto dialog-body space-y-4 flex-1">
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block" for="teamName">Team name</label>
                <input name="teamName" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="teamName" placeholder="e.g. Alpha Squad" required type="text" />
            </div>

            <div id="membersSection" class="hidden space-y-4 pt-4 border-t border-outline-variant">
                <h3 class="font-bold text-on-surface">Manage Members</h3>
                <p class="text-body-sm text-outline">Select technicians and assign a single leader.</p>
                <div class="space-y-2 max-h-[300px] overflow-y-auto pr-2" id="techChecklist">
                    <p class="text-outline text-sm">Loading technicians…</p>
                </div>
            </div>
        </div>

        <div class="dialog-footer border-t border-outline-variant bg-surface-container-low flex justify-end gap-4">
            <button class="px-4 py-2.5 font-bold text-on-surface-variant hover:bg-white/10 rounded-lg transition-colors" onclick="closeModal()" type="button">Cancel</button>
            <button class="px-6 py-2.5 bg-secondary text-on-secondary font-bold rounded-lg hover:brightness-105 active:scale-95 flex items-center gap-2" id="saveTeamBtn" onclick="saveTeam()">
                <span aria-hidden="true" class="material-symbols-outlined text-sm">save</span>
                Save Team
            </button>
        </div>
    </div>
</dialog>
@endsection

@section('scripts')
<script>
    let currentEditTeamId = null;
    let allTechnicians = [];

    async function loadData() {
        await Promise.all([loadTeams(), loadTechnicians()]);
    }

    async function loadTechnicians() {
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/users/technicians', {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            if (response.ok) {
                allTechnicians = await response.json();
            }
        } catch (err) {
            console.error(err);
        }
    }

    async function loadTeams() {
        const error = document.getElementById('load-error');
        error.hidden = true;
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/teams', {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            if (!response.ok) throw new Error("List request failed");
            const data = await response.json();
            const tbody = document.getElementById('teamsTableBody');

            if (data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-6 py-8 text-center text-outline">No teams found.</td></tr>`;
                return;
            }

            tbody.innerHTML = data.map(team => {
                const leader = team.members ? team.members.find(m => m.pivot && m.pivot.is_leader) : null;
                const leaderName = leader ? escapeHtml(leader.name) : '<span class="text-error text-xs font-bold">No Leader</span>';
                const count = team.members ? team.members.length : 0;

                return `
                    <tr class="hover:bg-white/[0.02] transition-colors group">
                        <td class="px-6 py-5 text-on-surface font-bold">${escapeHtml(team.name)}</td>
                        <td class="px-6 py-5 text-on-surface-variant">
                            <div class="flex items-center gap-2">
                                <span aria-hidden="true" class="material-symbols-outlined text-sm">group</span>
                                ${count} members
                            </div>
                        </td>
                        <td class="px-6 py-5 text-on-surface-variant">${leaderName}</td>
                        <td class="px-6 py-5 text-right">
                            <button onclick="editTeam(${team.id}, ${escapeHtml(JSON.stringify(team.name))}, ${escapeHtml(JSON.stringify(team.members || []))})" class="px-3 py-1.5 border border-outline-variant hover:border-secondary hover:text-secondary rounded-lg font-semibold text-xs transition-colors text-on-surface">
                                Manage Team
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            console.error(err);
            error.hidden = false;
            document.getElementById('teamsTableBody').innerHTML = Dispatch.rowMessage(4, 'Data unavailable.');
        }
    }

    function openModal() {
        currentEditTeamId = null;
        document.getElementById('teamName').value = '';
        document.getElementById('modalTitle').innerText = 'Create New Team';
        document.getElementById('modalDesc').innerText = 'Assemble a new dispatch unit.';
        document.getElementById('membersSection').classList.add('hidden'); // Only manage members after creation or in edit mode

        Dispatch.openDialog('teamModal');
    }

    function editTeam(id, name, members) {
        currentEditTeamId = id;
        document.getElementById('teamName').value = name;
        document.getElementById('modalTitle').innerText = 'Manage Team: ' + name;
        document.getElementById('modalDesc').innerText = 'Update team name, members, and leader.';

        // Populate members checklist
        const checklist = document.getElementById('techChecklist');
        checklist.innerHTML = allTechnicians.map(tech => {
            const memberRecord = members.find(m => m.id === tech.id);
            const isMember = !!memberRecord;
            const isLeader = memberRecord && memberRecord.pivot && memberRecord.pivot.is_leader;

            return `
                <div class="flex items-center justify-between p-3 bg-surface-container-low rounded-lg border border-outline-variant hover:border-white/20 transition-colors">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" id="tech_mem_${tech.id}" class="rounded bg-surface border-outline-variant text-secondary focus:ring-secondary" ${isMember ? 'checked' : ''} onchange="toggleLeaderRadio(${tech.id})">
                        <label for="tech_mem_${tech.id}" class="text-on-surface text-sm cursor-pointer">${escapeHtml(tech.name)} (@${escapeHtml(tech.username)})</label>
                    </div>
                    <div class="flex items-center gap-2 ${isMember ? '' : 'opacity-30 pointer-events-none'}" id="leader_opt_${tech.id}">
                        <input type="radio" name="leader_radio" id="tech_lead_${tech.id}" value="${tech.id}" class="text-secondary focus:ring-pink-500 bg-black border-white/20" ${isLeader ? 'checked' : ''}>
                        <label for="tech_lead_${tech.id}" class="text-xs text-on-surface-variant font-bold cursor-pointer">Leader</label>
                    </div>
                </div>
            `;
        }).join('');

        document.getElementById('membersSection').classList.remove('hidden');
        Dispatch.openDialog('teamModal');
    }

    function toggleLeaderRadio(techId) {
        const isChecked = document.getElementById(`tech_mem_${techId}`).checked;
        const leaderOpt = document.getElementById(`leader_opt_${techId}`);
        const leaderRadio = document.getElementById(`tech_lead_${techId}`);

        if (isChecked) {
            leaderOpt.classList.remove('opacity-30', 'pointer-events-none');
        } else {
            leaderOpt.classList.add('opacity-30', 'pointer-events-none');
            leaderRadio.checked = false;
        }
    }

    function closeModal() {
        document.getElementById('teamModal').close();
    }

    async function saveTeam() {
        const name = document.getElementById('teamName').value.trim();
        if (!name) return alert('Team name is required');

        const token = localStorage.getItem('api_token');
        const btn = document.getElementById('saveTeamBtn');
        const originalBtnText = btn.innerHTML;
        btn.innerHTML = 'Saving...';
        btn.disabled = true;

        try {
            let teamId = currentEditTeamId;

            // 1. Create or Update Team Name
            if (teamId) {
                // Update
                await fetch(`/api/v1/admin/teams/${teamId}`, {
                    method: 'PUT',
                    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name })
                });
            } else {
                // Create
                const res = await fetch('/api/v1/admin/teams', {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name })
                });
                const data = await res.json();
                teamId = data.id;
            }

            // 2. If managing members (edit mode or newly created and immediately updating... wait, new teams close modal if no members section, but let's just do it if members section is visible)
            if (!document.getElementById('membersSection').classList.contains('hidden')) {
                const memberIds = [];
                const leaderIdStr = document.querySelector('input[name="leader_radio"]:checked')?.value;
                const leaderId = leaderIdStr ? parseInt(leaderIdStr) : null;

                if (!leaderId) {
                    alert('Please assign a leader to the team.');
                    btn.innerHTML = originalBtnText;
                    btn.disabled = false;
                    return;
                }

                allTechnicians.forEach(tech => {
                    const cb = document.getElementById(`tech_mem_${tech.id}`);
                    if (cb && cb.checked) {
                        memberIds.push(tech.id);
                    }
                });

                const syncRes = await fetch(`/api/v1/admin/teams/${teamId}/sync-members`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ leader_id: leaderId, member_ids: memberIds })
                });

                if (!syncRes.ok) {
                    const errData = await syncRes.json();
                    alert('Team saved, but failed to sync members: ' + (errData.message || 'Unknown error'));
                }
            }

            closeModal();
            loadTeams();
        } catch (e) {
            console.error(e);
            alert('An error occurred while saving the team.');
        } finally {
            btn.innerHTML = originalBtnText;
            btn.disabled = false;
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    loadData();
</script>
@endsection
