@extends('layouts.app')

@slot('title')
    Team Management - LogiFlow Dispatch
@endslot

@section('header-actions')
<button onclick="openModal()" class="bg-secondary text-on-secondary px-6 py-2 rounded-lg flex items-center gap-2 font-semibold text-body-sm transition-all shadow-lg shadow-primary/20 hover:brightness-105 active:scale-95">
    <span class="material-symbols-outlined text-[20px]">groups</span>
    Create New Team
</button>
@endsection

@section('content')
<div class="flex items-center justify-between mb-4">
    <div>
        <h2 class="font-headline-lg text-headline-lg text-white mb-1">Team Management</h2>
        <p class="text-outline font-body-md">Create dispatch teams, elect leaders, and organize workforce.</p>
    </div>
</div>

<!-- Team Directory Table -->
<div class="glass-card rounded-xl overflow-hidden shadow-2xl">
    <div class="px-6 py-5 border-b border-white/10 flex items-center justify-between">
        <h2 class="text-headline-md font-headline-md text-on-surface text-white">Active Teams</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-white/5 border-b border-white/10">
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider">Team Name</th>
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider">Members</th>
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider">Leader</th>
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="teamsTableBody" class="divide-y divide-white/5">
                <tr>
                    <td colspan="4" class="px-6 py-8 text-center text-outline">Loading teams...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Team Modal Overlay -->
<div class="fixed inset-0 z-[100] hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-6" id="teamModal">
    <div class="glass-modal w-full max-w-2xl rounded-xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-8 py-5 border-b border-white/10 flex justify-between items-center bg-white/5">
            <div>
                <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface text-white" id="modalTitle">Create New Team</h2>
                <p class="text-body-sm text-on-surface-variant" id="modalDesc">Assemble a new dispatch unit.</p>
            </div>
            <button class="p-2 hover:bg-white/10 rounded-full text-white transition-colors" onclick="closeModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="overflow-y-auto p-8 space-y-6 flex-1">
            <div class="space-y-2">
                <label class="font-label-caps text-label-caps text-on-surface-variant block">TEAM NAME</label>
                <input class="w-full bg-[#1A1B3A] border border-white/10 rounded-lg px-4 py-3 text-white focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="teamName" placeholder="e.g. Alpha Squad" required type="text" />
            </div>
            
            <div id="membersSection" class="hidden space-y-4 pt-4 border-t border-white/10">
                <h3 class="font-bold text-white">Manage Members</h3>
                <p class="text-body-sm text-outline">Select technicians and assign a single leader.</p>
                <div class="space-y-2 max-h-[300px] overflow-y-auto pr-2" id="techChecklist">
                    <p class="text-outline text-sm">Loading technicians...</p>
                </div>
            </div>
        </div>
        
        <div class="px-8 py-5 border-t border-white/10 bg-white/5 flex justify-end gap-4">
            <button class="px-4 py-2.5 font-bold text-on-surface-variant hover:bg-white/10 rounded-lg transition-colors" onclick="closeModal()" type="button">Cancel</button>
            <button class="px-6 py-2.5 bg-secondary text-on-secondary font-bold rounded-lg shadow-lg shadow-secondary/20 hover:brightness-105 active:scale-95 transition-all flex items-center gap-2" id="saveTeamBtn" onclick="saveTeam()">
                <span class="material-symbols-outlined text-sm">save</span>
                Save Team
            </button>
        </div>
    </div>
</div>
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
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/teams', {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            const data = await response.json();
            const tbody = document.getElementById('teamsTableBody');
            
            if (data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-6 py-8 text-center text-outline">No teams found.</td></tr>`;
                return;
            }

            tbody.innerHTML = data.map(team => {
                const leader = team.members ? team.members.find(m => m.pivot && m.pivot.is_leader) : null;
                const leaderName = leader ? leader.name : '<span class="text-error text-xs uppercase font-bold">No Leader</span>';
                const count = team.members ? team.members.length : 0;
                
                return `
                    <tr class="hover:bg-white/[0.02] transition-colors group">
                        <td class="px-6 py-5 text-white font-bold">${escapeHtml(team.name)}</td>
                        <td class="px-6 py-5 text-on-surface-variant">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">group</span>
                                ${count} members
                            </div>
                        </td>
                        <td class="px-6 py-5 text-on-surface-variant">${leaderName}</td>
                        <td class="px-6 py-5 text-right">
                            <button onclick="editTeam(${team.id}, '${escapeHtml(team.name)}', ${escapeHtml(JSON.stringify(team.members || []))})" class="px-3 py-1.5 border border-white/10 hover:border-secondary hover:text-secondary rounded-lg font-semibold text-xs transition-colors text-white">
                                Manage Team
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            console.error(err);
            document.getElementById('teamsTableBody').innerHTML = `<tr><td colspan="4" class="px-6 py-8 text-center text-error">Failed to load teams.</td></tr>`;
        }
    }

    function openModal() {
        currentEditTeamId = null;
        document.getElementById('teamName').value = '';
        document.getElementById('modalTitle').innerText = 'Create New Team';
        document.getElementById('modalDesc').innerText = 'Assemble a new dispatch unit.';
        document.getElementById('membersSection').classList.add('hidden'); // Only manage members after creation or in edit mode
        
        document.getElementById('teamModal').classList.remove('hidden');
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
                <div class="flex items-center justify-between p-3 bg-white/5 rounded-lg border border-white/5 hover:border-white/20 transition-colors">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" id="tech_mem_${tech.id}" class="rounded bg-black border-white/20 text-secondary focus:ring-secondary" ${isMember ? 'checked' : ''} onchange="toggleLeaderRadio(${tech.id})">
                        <label for="tech_mem_${tech.id}" class="text-white text-sm cursor-pointer">${escapeHtml(tech.name)} (@${escapeHtml(tech.username)})</label>
                    </div>
                    <div class="flex items-center gap-2 ${isMember ? '' : 'opacity-30 pointer-events-none'}" id="leader_opt_${tech.id}">
                        <input type="radio" name="leader_radio" id="tech_lead_${tech.id}" value="${tech.id}" class="text-pink-500 focus:ring-pink-500 bg-black border-white/20" ${isLeader ? 'checked' : ''}>
                        <label for="tech_lead_${tech.id}" class="text-xs text-pink-400 font-bold uppercase tracking-wider cursor-pointer">Leader</label>
                    </div>
                </div>
            `;
        }).join('');
        
        document.getElementById('membersSection').classList.remove('hidden');
        document.getElementById('teamModal').classList.remove('hidden');
    }

    function toggleLeaderRadio(techId) {
        const isChecked = document.getElementById(\`tech_mem_\${techId}\`).checked;
        const leaderOpt = document.getElementById(\`leader_opt_\${techId}\`);
        const leaderRadio = document.getElementById(\`tech_lead_\${techId}\`);
        
        if (isChecked) {
            leaderOpt.classList.remove('opacity-30', 'pointer-events-none');
        } else {
            leaderOpt.classList.add('opacity-30', 'pointer-events-none');
            leaderRadio.checked = false;
        }
    }

    function closeModal() {
        document.getElementById('teamModal').classList.add('hidden');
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
                await fetch(\`/api/v1/admin/teams/\${teamId}\`, {
                    method: 'PUT',
                    headers: { 'Authorization': \`Bearer \${token}\`, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name })
                });
            } else {
                // Create
                const res = await fetch('/api/v1/admin/teams', {
                    method: 'POST',
                    headers: { 'Authorization': \`Bearer \${token}\`, 'Content-Type': 'application/json' },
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
