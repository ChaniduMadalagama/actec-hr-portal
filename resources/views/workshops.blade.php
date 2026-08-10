@extends('layouts.app')

@slot('title')
    Workshop Management - LogiFlow Dispatch
@endslot

@section('header-actions')
<button onclick="openModal()" class="bg-secondary text-on-secondary px-6 py-2 rounded-lg flex items-center gap-2 font-semibold text-body-sm transition-all shadow-lg shadow-primary/20 hover:brightness-105 active:scale-95">
    <span class="material-symbols-outlined text-[20px]">add_business</span>
    Add Workshop
</button>
@endsection

@section('content')
<div class="flex items-center justify-between mb-4">
    <div>
        <h2 class="font-headline-lg text-headline-lg text-white mb-1">Workshop Management</h2>
        <p class="text-outline font-body-md">Manage static employer locations for daily allocations.</p>
    </div>
</div>

<div class="glass-card rounded-xl overflow-hidden shadow-2xl">
    <div class="px-6 py-5 border-b border-white/10 flex items-center justify-between">
        <h2 class="text-headline-md font-headline-md text-on-surface text-white">Registered Workshops</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-white/5 border-b border-white/10">
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider">Name</th>
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider">Address</th>
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider">Coordinates</th>
                    <th class="px-6 py-4 text-label-caps font-label-caps text-on-surface-variant uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="workshopsTableBody" class="divide-y divide-white/5">
                <tr>
                    <td colspan="4" class="px-6 py-8 text-center text-outline">Loading workshops...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="fixed inset-0 z-[100] hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-6" id="workshopModal">
    <div class="glass-modal w-full max-w-md rounded-xl shadow-2xl overflow-hidden flex flex-col">
        <div class="px-8 py-5 border-b border-white/10 flex justify-between items-center bg-white/5">
            <div>
                <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface text-white" id="modalTitle">Add Workshop</h2>
            </div>
            <button class="p-2 hover:bg-white/10 rounded-full text-white transition-colors" onclick="closeModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="workshopForm" class="p-8 space-y-6" onsubmit="saveWorkshop(event)">
            <input type="hidden" id="workshopId">
            <div class="space-y-2">
                <label class="font-label-caps text-label-caps text-on-surface-variant block">WORKSHOP NAME</label>
                <input class="w-full bg-[#1A1B3A] border border-white/10 rounded-lg px-4 py-3 text-white focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="wsName" required type="text" />
            </div>
            <div class="space-y-2">
                <label class="font-label-caps text-label-caps text-on-surface-variant block">ADDRESS</label>
                <input class="w-full bg-[#1A1B3A] border border-white/10 rounded-lg px-4 py-3 text-white focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="wsAddress" required type="text" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="font-label-caps text-label-caps text-on-surface-variant block mb-1 text-[10px]">LATITUDE (Optional)</label>
                    <input class="w-full bg-[#1A1B3A] border border-white/10 rounded-lg px-4 py-2.5 text-white focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="wsLat" type="number" step="any" placeholder="e.g. 6.9271" />
                </div>
                <div>
                    <label class="font-label-caps text-label-caps text-on-surface-variant block mb-1 text-[10px]">LONGITUDE (Optional)</label>
                    <input class="w-full bg-[#1A1B3A] border border-white/10 rounded-lg px-4 py-2.5 text-white focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="wsLng" type="number" step="any" placeholder="e.g. 79.8612" />
                </div>
            </div>
            <div class="pt-6 border-t border-white/10 flex justify-end gap-4">
                <button class="px-4 py-2.5 font-bold text-on-surface-variant hover:bg-white/10 rounded-lg transition-colors" onclick="closeModal()" type="button">Cancel</button>
                <button class="px-6 py-2.5 bg-secondary text-on-secondary font-bold rounded-lg shadow-lg shadow-secondary/20 hover:brightness-105 active:scale-95 transition-all" type="submit" id="saveBtn">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    async function loadWorkshops() {
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/workshops', {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            const data = await response.json();
            const tbody = document.getElementById('workshopsTableBody');
            
            if (data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-6 py-8 text-center text-outline">No workshops registered.</td></tr>`;
                return;
            }

            tbody.innerHTML = data.map(ws => `
                <tr class="hover:bg-white/[0.02] transition-colors group">
                    <td class="px-6 py-5 text-white font-bold">${escapeHtml(ws.name)}</td>
                    <td class="px-6 py-5 text-on-surface-variant">${escapeHtml(ws.address)}</td>
                    <td class="px-6 py-5 text-secondary text-sm font-mono">${ws.latitude}, ${ws.longitude}</td>
                    <td class="px-6 py-5 text-right">
                        <button onclick="editWorkshop(${ws.id}, '${escapeHtml(ws.name)}', '${escapeHtml(ws.address)}', ${ws.latitude}, ${ws.longitude})" class="px-3 py-1.5 border border-white/10 hover:border-secondary hover:text-secondary rounded-lg font-semibold text-xs transition-colors text-white">
                            Edit
                        </button>
                        <button onclick="deleteWorkshop(${ws.id})" class="px-3 py-1.5 border border-white/10 hover:border-error hover:text-error rounded-lg font-semibold text-xs transition-colors text-white ml-2">
                            Delete
                        </button>
                    </td>
                </tr>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    }

    function openModal() {
        document.getElementById('workshopId').value = '';
        document.getElementById('wsName').value = '';
        document.getElementById('wsAddress').value = '';
        document.getElementById('wsLat').value = '';
        document.getElementById('wsLng').value = '';
        document.getElementById('modalTitle').innerText = 'Add Workshop';
        document.getElementById('workshopModal').classList.remove('hidden');
    }

    function editWorkshop(id, name, address, lat, lng) {
        document.getElementById('workshopId').value = id;
        document.getElementById('wsName').value = name;
        document.getElementById('wsAddress').value = address;
        document.getElementById('wsLat').value = lat;
        document.getElementById('wsLng').value = lng;
        document.getElementById('modalTitle').innerText = 'Edit Workshop';
        document.getElementById('workshopModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('workshopModal').classList.add('hidden');
    }

    async function saveWorkshop(e) {
        e.preventDefault();
        const token = localStorage.getItem('api_token');
        const id = document.getElementById('workshopId').value;
        const payload = {
            name: document.getElementById('wsName').value,
            address: document.getElementById('wsAddress').value,
            latitude: parseFloat(document.getElementById('wsLat').value),
            longitude: parseFloat(document.getElementById('wsLng').value),
        };

        const method = id ? 'PUT' : 'POST';
        const url = id ? `/api/v1/admin/workshops/${id}` : '/api/v1/admin/workshops';

        try {
            await fetch(url, {
                method,
                headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            closeModal();
            loadWorkshops();
        } catch (err) {
            console.error(err);
            alert('Failed to save workshop');
        }
    }

    async function deleteWorkshop(id) {
        if(!confirm('Are you sure you want to delete this workshop?')) return;
        const token = localStorage.getItem('api_token');
        try {
            await fetch(`/api/v1/admin/workshops/${id}`, {
                method: 'DELETE',
                headers: { 'Authorization': `Bearer ${token}` }
            });
            loadWorkshops();
        } catch(e) {
            alert('Failed to delete');
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    loadWorkshops();
</script>
@endsection
