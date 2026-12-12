@extends('layouts.dispatch')

@section('title', 'Workshops')
@section('admin-utilities', '1')

@section('header-actions')
<button type="button" class="button primary" onclick="openModal()">+ Add workshop</button>
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Workshops', 'description' => 'Manage workshop locations and their service coordinates.'])
<div class="message" id="load-error" hidden><span role="status">Could not load workshops.</span> <button class="button" type="button" onclick="loadWorkshops()">Retry</button></div>

<div class="panel rounded-lg overflow-hidden">
    <div class="section-heading">
        <h2 class="text-headline-md text-on-surface">Registered Workshops</h2>
    </div>
    <div class="table-scroll admin-table-scroll" tabindex="0" role="region" aria-label="Table results">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant">
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Name</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Address</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant">Coordinates</th>
                    <th scope="col" class="px-6 py-4 text-label-caps text-on-surface-variant text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="workshopsTableBody" class="divide-y divide-outline-variant">
                <tr>
                    <td colspan="4" class="px-6 py-8 text-center text-outline">Loading workshops…</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<dialog id="workshopModal" class="admin-dialog" aria-labelledby="modalTitle">
    <div class="dialog-content w-full max-w-md rounded-lg overflow-hidden flex flex-col">
        <div class="dialog-heading border-b border-outline-variant flex justify-between items-center bg-surface-container-low">
            <div>
                <h2 class="text-headline-sm font-bold text-on-surface" id="modalTitle">Add Workshop</h2>
            </div>
            <button class="p-2 hover:bg-white/10 rounded-md text-on-surface transition-colors" onclick="closeModal()" aria-label="Close">
                <span aria-hidden="true" class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="workshopForm" class="dialog-body space-y-4" onsubmit="saveWorkshop(event)">
            <input name="workshopId" type="hidden" id="workshopId">
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block" for="wsName">Workshop name</label>
                <input name="wsName" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="wsName" required type="text" />
            </div>
            <div class="space-y-2">
                <label class="text-label-caps text-on-surface-variant block" for="wsAddress">Address</label>
                <input name="wsAddress" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" id="wsAddress" required type="text" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-label-caps text-on-surface-variant block mb-1 text-[10px]" for="wsLat">Latitude (optional)</label>
                    <input name="wsLat" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="wsLat" type="number" step="any" placeholder="e.g. 6.9271" />
                </div>
                <div>
                    <label class="text-label-caps text-on-surface-variant block mb-1 text-[10px]" for="wsLng">Longitude (optional)</label>
                    <input name="wsLng" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="wsLng" type="number" step="any" placeholder="e.g. 79.8612" />
                </div>
            </div>
            <div class="pt-6 border-t border-outline-variant flex justify-end gap-4">
                <button class="px-4 py-2.5 font-bold text-on-surface-variant hover:bg-white/10 rounded-lg transition-colors" onclick="closeModal()" type="button">Cancel</button>
                <button class="px-6 py-2.5 bg-secondary text-on-secondary font-bold rounded-lg hover:brightness-105 active:scale-95" type="submit" id="saveBtn">Save</button>
            </div>
        </form>
    </div>
</dialog>
@endsection

@section('scripts')
<script>
    async function loadWorkshops() {
        const error = document.getElementById('load-error');
        error.hidden = true;
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch('/api/v1/admin/workshops', {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            if (!response.ok) throw new Error("List request failed");
            const data = await response.json();
            const tbody = document.getElementById('workshopsTableBody');

            if (data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-6 py-8 text-center text-outline">No workshops registered.</td></tr>`;
                return;
            }

            tbody.innerHTML = data.map(ws => `
                <tr class="hover:bg-white/[0.02] transition-colors group">
                    <td class="px-6 py-5 text-on-surface font-bold">${escapeHtml(ws.name)}</td>
                    <td class="px-6 py-5 text-on-surface-variant">${escapeHtml(ws.address)}</td>
                    <td class="px-6 py-5 text-secondary text-sm">${ws.latitude}, ${ws.longitude}</td>
                    <td class="px-6 py-5 text-right">
                        <button onclick="editWorkshop(${ws.id}, ${escapeHtml(JSON.stringify(ws.name))}, ${escapeHtml(JSON.stringify(ws.address))}, ${ws.latitude}, ${ws.longitude})" class="px-3 py-1.5 border border-outline-variant hover:border-secondary hover:text-secondary rounded-lg font-semibold text-xs transition-colors text-on-surface">
                            Edit
                        </button>
                        <button onclick="deleteWorkshop(${ws.id})" class="px-3 py-1.5 border border-outline-variant hover:border-error hover:text-error rounded-lg font-semibold text-xs transition-colors text-on-surface ml-2">
                            Delete
                        </button>
                    </td>
                </tr>
            `).join('');
        } catch (err) {
            console.error(err);
            error.hidden = false;
            document.getElementById('workshopsTableBody').innerHTML = Dispatch.rowMessage(4, 'Data unavailable.');
        }
    }

    function openModal() {
        document.getElementById('workshopId').value = '';
        document.getElementById('wsName').value = '';
        document.getElementById('wsAddress').value = '';
        document.getElementById('wsLat').value = '';
        document.getElementById('wsLng').value = '';
        document.getElementById('modalTitle').innerText = 'Add Workshop';
        Dispatch.openDialog('workshopModal');
    }

    function editWorkshop(id, name, address, lat, lng) {
        document.getElementById('workshopId').value = id;
        document.getElementById('wsName').value = name;
        document.getElementById('wsAddress').value = address;
        document.getElementById('wsLat').value = lat;
        document.getElementById('wsLng').value = lng;
        document.getElementById('modalTitle').innerText = 'Edit Workshop';
        Dispatch.openDialog('workshopModal');
    }

    function closeModal() {
        document.getElementById('workshopModal').close();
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
