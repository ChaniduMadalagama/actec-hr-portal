@extends('layouts.dispatch')

@section('title', 'Workshops')
@section('admin-utilities', '1')

@section('header-actions')
<button type="button" class="button primary" onclick="openModal()">+ Add workshop</button>
@endsection

@section('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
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
            <div class="space-y-2">
                <p class="text-label-caps text-on-surface-variant">Map location (optional)</p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="button" id="pickWorkshopLocation">Pick on map</button>
                    <button type="button" class="button" id="clearWorkshopLocation" hidden>Clear pin</button>
                    <span class="secondary" id="workshopLocationStatus" role="status">No pin selected</span>
                </div>
            </div>
            <div class="pt-6 border-t border-outline-variant flex justify-end gap-4">
                <button class="px-4 py-2.5 font-bold text-on-surface-variant hover:bg-white/10 rounded-lg transition-colors" onclick="closeModal()" type="button">Cancel</button>
                <button class="px-6 py-2.5 bg-secondary text-on-secondary font-bold rounded-lg hover:brightness-105 active:scale-95" type="submit" id="saveBtn">Save</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="allocationModal" class="admin-dialog" aria-labelledby="allocationTitle">
    <div class="dialog-heading border-b border-outline-variant">
        <h2 id="allocationTitle">Allocate technician</h2>
        <p class="secondary" id="allocationWorkshop"></p>
    </div>
    <form id="allocationForm" class="dialog-body space-y-4">
        <input id="allocationWorkshopId" type="hidden">
        <label class="field">Technician
            <select id="allocationTechnician" name="user_id" required>
                <option value="">Choose a technician</option>
            </select>
        </label>
        <label class="field">Start date
            <input type="date" id="allocationStart" name="start_date" required>
        </label>
        <label class="field">End date
            <input type="date" id="allocationEnd" name="end_date" aria-describedby="allocationDateHelp">
        </label>
        <p id="allocationDateHelp" class="secondary">Leave the end date blank for a one-day assignment.</p>
        <p id="allocationError" class="message" role="alert" hidden></p>
        <div class="actions justify-end">
            <button type="button" class="button" id="cancelAllocation">Cancel</button>
            <button type="submit" class="button primary" id="saveAllocation" disabled>Allocate technician</button>
        </div>
    </form>
</dialog>
<p class="secondary" role="status" id="allocationStatus"></p>

<dialog id="workshopMapModal" class="admin-dialog" aria-labelledby="workshopMapTitle">
    <div class="dialog-heading border-b border-outline-variant">
        <h2 id="workshopMapTitle">Pick workshop location</h2>
        <p class="secondary">Click the map or drag the pin to the workshop.</p>
    </div>
    <div id="workshopMap" aria-label="Workshop location map"></div>
    <div class="dialog-footer flex flex-wrap justify-between gap-2">
        <button type="button" class="button" id="useWorkshopMapCenter">Use map center</button>
        <div class="actions">
            <form method="dialog"><button class="button">Cancel</button></form>
            <button type="button" class="button primary" id="confirmWorkshopLocation" disabled>Confirm location</button>
        </div>
    </div>
</dialog>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    const mapDialog = document.getElementById('workshopMapModal');
    const confirmLocation = document.getElementById('confirmWorkshopLocation');
    const locationStatus = document.getElementById('workshopLocationStatus');
    const clearLocation = document.getElementById('clearWorkshopLocation');
    let workshopLocation = null;
    let draftLocation = null;
    let workshopMap;
    let workshopMarker;

    function setWorkshopLocation(location) {
        workshopLocation = location;
        clearLocation.hidden = !location;
        locationStatus.textContent = location ? 'Pin selected' : 'No pin selected';
    }

    function placeWorkshopPin(latlng) {
        draftLocation = latlng;
        workshopMarker.setLatLng(latlng).addTo(workshopMap);
        confirmLocation.disabled = false;
    }

    document.getElementById('pickWorkshopLocation').addEventListener('click', () => {
        if (!window.L) {
            locationStatus.textContent = 'Map unavailable. Try again after reloading.';
            return;
        }

        const center = workshopLocation ?? [6.9271, 79.8612];
        Dispatch.openDialog('workshopMapModal');
        if (!workshopMap) {
            workshopMap = L.map('workshopMap').setView(center, 14);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(workshopMap);
            workshopMarker = L.marker(center, { draggable: true, alt: 'Workshop pin' });
            workshopMarker.on('dragend', () => placeWorkshopPin(workshopMarker.getLatLng()));
            workshopMap.on('click', event => placeWorkshopPin(event.latlng));
        }
        workshopMap.invalidateSize();
        workshopMap.setView(center, 14);
        draftLocation = null;
        confirmLocation.disabled = true;
        workshopMarker.remove();
        if (workshopLocation) placeWorkshopPin(L.latLng(workshopLocation));
    });

    document.getElementById('useWorkshopMapCenter').addEventListener('click', () => {
        placeWorkshopPin(workshopMap.getCenter());
    });

    confirmLocation.addEventListener('click', () => {
        if (!draftLocation) return;
        setWorkshopLocation([draftLocation.lat, draftLocation.lng]);
        mapDialog.close();
    });

    clearLocation.addEventListener('click', () => {
        setWorkshopLocation(null);
        document.getElementById('pickWorkshopLocation').focus();
    });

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
                    <td class="px-6 py-5 text-secondary text-sm">${ws.latitude != null && ws.longitude != null ? `${escapeHtml(ws.latitude)}, ${escapeHtml(ws.longitude)}` : 'No pin'}</td>
                    <td class="px-6 py-5 text-right">
                        <button type="button" class="button" onclick="openAllocation(${ws.id}, ${escapeHtml(JSON.stringify(ws.name))})">Allocate</button>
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
        setWorkshopLocation(null);
        document.getElementById('modalTitle').innerText = 'Add Workshop';
        Dispatch.openDialog('workshopModal');
    }

    function editWorkshop(id, name, address, lat, lng) {
        document.getElementById('workshopId').value = id;
        document.getElementById('wsName').value = name;
        document.getElementById('wsAddress').value = address;
        setWorkshopLocation(lat != null && lng != null ? [Number(lat), Number(lng)] : null);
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
            latitude: workshopLocation?.[0] ?? null,
            longitude: workshopLocation?.[1] ?? null,
        };

        const method = id ? 'PUT' : 'POST';
        const url = id ? `/api/v1/admin/workshops/${id}` : '/api/v1/admin/workshops';

        try {
            const response = await fetch(url, {
                method,
                headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            if (!response.ok) throw new Error("Workshop save failed");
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

    const allocationForm = document.getElementById('allocationForm');
    const allocationDialog = document.getElementById('allocationModal');
    const allocationError = document.getElementById('allocationError');
    const allocationSave = document.getElementById('saveAllocation');
    const technicianSelect = document.getElementById('allocationTechnician');
    const allocationStart = document.getElementById('allocationStart');
    const allocationEnd = document.getElementById('allocationEnd');
    let allocationLoading = null;

    async function openAllocation(id, name) {
        allocationForm.reset();
        allocationEnd.min = '';
        allocationError.hidden = true;
        allocationSave.disabled = true;
        document.getElementById('allocationStatus').textContent = '';
        document.getElementById('allocationWorkshopId').value = id;
        document.getElementById('allocationWorkshop').textContent = name;
        technicianSelect.replaceChildren(new Option('Loading technicians…', ''));
        Dispatch.openDialog('allocationModal');

        allocationLoading?.abort();
        allocationLoading = new AbortController();
        const {signal} = allocationLoading;
        try {
            const technicians = await Dispatch.request('/api/v1/admin/users/technicians', 'GET', signal);
            if (signal.aborted) return;
            technicianSelect.replaceChildren(
                new Option(technicians.length ? 'Choose a technician' : 'No technicians available', ''),
                ...technicians.map(technician => new Option(technician.name, technician.id)),
            );
            allocationSave.disabled = technicians.length === 0;
        } catch {
            if (signal.aborted) return;
            technicianSelect.replaceChildren(new Option('Technicians unavailable', ''));
            allocationError.hidden = false;
            allocationError.textContent = 'Could not load technicians. Close and reopen to retry.';
        }
    }

    document.getElementById('cancelAllocation').addEventListener('click', () => allocationDialog.close());
    allocationDialog.addEventListener('close', () => allocationLoading?.abort());
    allocationStart.addEventListener('change', () => {
        allocationEnd.min = allocationStart.value;
    });

    allocationForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (allocationSave.disabled) return;
        allocationSave.disabled = true;
        allocationError.hidden = true;
        try {
            const response = await fetch('/api/v1/admin/workshops/allocate', {
                method: 'POST',
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    workshop_id: Number(document.getElementById('allocationWorkshopId').value),
                    user_id: Number(technicianSelect.value),
                    start_date: allocationStart.value,
                    end_date: allocationEnd.value || allocationStart.value,
                }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Could not allocate the technician.');
            allocationDialog.close();
            document.getElementById('allocationStatus').textContent = 'Technician allocated successfully.';
        } catch (error) {
            allocationError.textContent = error.message;
            allocationError.hidden = false;
        } finally {
            allocationSave.disabled = false;
        }
    });

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    loadWorkshops();
</script>
@endsection
