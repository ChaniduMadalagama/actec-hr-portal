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

<dialog id="workshopModal" class="workflow-dialog" aria-labelledby="modalTitle">
    <div class="dialog-heading">
        <h2 id="modalTitle">Add workshop</h2>
        @include('dispatch.dialog-close')
    </div>
    <form id="workshopForm" class="dialog-form" onsubmit="saveWorkshop(event)">
        <div class="dialog-body dialog-fields">
            <input name="workshopId" type="hidden" id="workshopId">
            <label class="field">Workshop name<input name="wsName" id="wsName" required type="text"></label>
            <label class="field">Address<input name="wsAddress" id="wsAddress" required type="text"></label>
            <div>
                <p class="field">Map location (optional)</p>
                <div class="actions workshop-location-actions">
                    <button type="button" class="button" id="pickWorkshopLocation">Pick on map</button>
                    <button type="button" class="button" id="clearWorkshopLocation" hidden>Clear pin</button>
                    <span class="secondary" id="workshopLocationStatus" role="status">No pin selected</span>
                </div>
            </div>
            <p class="message" role="alert" id="workshopSaveError" hidden></p>
        </div>
        <div class="dialog-footer">
            <button class="button" onclick="closeModal()" type="button">Back</button>
            <button class="button primary" type="submit" id="saveBtn">Save workshop</button>
        </div>
    </form>
</dialog>

<dialog id="allocationHistory" class="workflow-dialog dialog-wide" aria-labelledby="allocationHistoryTitle" aria-describedby="allocationHistoryWorkshop">
    <div class="dialog-heading">
        <div><h2 id="allocationHistoryTitle">Workshop allocations</h2><p class="secondary" id="allocationHistoryWorkshop"></p></div>
        @include('dispatch.dialog-close')
    </div>
    <p class="message dialog-table-notice" role="alert" id="allocationHistoryError" hidden></p>
    <div class="dialog-body dialog-table-body">
        <table class="dialog-table" role="table" aria-label="Allocation records">
            <thead role="rowgroup"><tr role="row">
                <th scope="col" role="columnheader">Technician</th><th scope="col" role="columnheader">Period</th>
                <th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader">Allocated by</th>
                <th scope="col" role="columnheader" class="text-right">Actions</th>
            </tr></thead>
            <tbody id="allocationHistoryRows" role="rowgroup"></tbody>
        </table>
    </div>
    <div class="dialog-footer">
        <button class="button primary" type="button" id="allocateFromHistory">Allocate technician</button>
    </div>
</dialog>

<dialog id="allocationModal" class="workflow-dialog" aria-labelledby="allocationTitle" aria-describedby="allocationWorkshop">
    <div class="dialog-heading">
        <div><h2 id="allocationTitle">Allocate technician</h2><p class="secondary" id="allocationWorkshop"></p></div>
        @include('dispatch.dialog-close')
    </div>
    <form id="allocationForm" class="dialog-form">
        <div class="dialog-body dialog-fields">
            <input id="allocationWorkshopId" type="hidden">
            <label class="field">Technician
                <select id="allocationTechnician" name="user_id" required><option value="">Choose a technician</option></select>
            </label>
            <div class="dialog-fields dialog-pair">
                <label class="field">Start date<input type="date" id="allocationStart" name="start_date" required></label>
                <label class="field">End date <input type="date" id="allocationEnd" name="end_date" aria-describedby="allocationDateHelp"></label>
            </div>
            <p id="allocationDateHelp" class="secondary">Leave the end date blank for a one-day assignment.</p>
            <p id="allocationError" class="message" role="alert" hidden></p>
        </div>
        <div class="dialog-footer">
            <button type="button" class="button" id="cancelAllocation">Back</button>
            <button type="submit" class="button primary" id="saveAllocation" disabled>Allocate technician</button>
        </div>
    </form>
</dialog>
<p class="secondary" role="status" id="allocationStatus"></p>

<dialog id="workshopMapModal" class="workflow-dialog dialog-wide" aria-labelledby="workshopMapTitle">
    <div class="dialog-heading border-b border-outline-variant">
        <h2 id="workshopMapTitle">Pick workshop location</h2>
        <p class="secondary">Click the map or drag the pin to the workshop.</p>
    </div>
    <div id="workshopMap" aria-label="Workshop location map"></div>
    <div class="dialog-footer flex flex-wrap justify-between gap-2">
        <button type="button" class="button map-center" id="useWorkshopMapCenter">Use map center</button>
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
                        <button type="button" class="button" onclick="openAllocationHistory(${ws.id}, ${escapeHtml(JSON.stringify(ws.name))})">View allocations</button>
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
        document.getElementById('modalTitle').innerText = 'Add workshop';
        document.getElementById('workshopSaveError').hidden = true;
        Dispatch.openDialog('workshopModal');
    }

    function editWorkshop(id, name, address, lat, lng) {
        document.getElementById('workshopId').value = id;
        document.getElementById('wsName').value = name;
        document.getElementById('wsAddress').value = address;
        setWorkshopLocation(lat != null && lng != null ? [Number(lat), Number(lng)] : null);
        document.getElementById('modalTitle').innerText = 'Edit workshop';
        document.getElementById('workshopSaveError').hidden = true;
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

        const error = document.getElementById('workshopSaveError');
        const save = document.getElementById('saveBtn');
        error.hidden = true;
        save.disabled = true;
        save.textContent = 'Saving…';
        const method = id ? 'PUT' : 'POST';
        const url = id ? `/api/v1/admin/workshops/${id}` : '/api/v1/admin/workshops';

        try {
            const response = await fetch(url, {
                method,
                headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload)
            });
            if (!response.ok) throw new Error((await response.json()).message || 'Could not save the workshop.');
            closeModal();
            loadWorkshops();
        } catch (err) {
            error.textContent = err.message || 'Could not save the workshop.';
            error.hidden = false;
        } finally {
            save.disabled = false;
            save.textContent = 'Save workshop';
        }
    }

    async function deleteWorkshop(id) {
        if (!await Dispatch.confirmAction({
            title: 'Delete workshop?',
            message: 'This removes the workshop from the directory.',
            label: 'Delete workshop',
            danger: true,
        })) return;
        const token = localStorage.getItem('api_token');
        try {
            const response = await fetch(`/api/v1/admin/workshops/${id}`, {
                method: 'DELETE',
                headers: { 'Authorization': `Bearer ${token}`, Accept: 'application/json' }
            });
            if (!response.ok) throw new Error((await response.json()).message || 'Could not delete workshop.');
            loadWorkshops();
        } catch(e) {
            alert(e.message);
        }
    }

    const allocationHistory = document.getElementById('allocationHistory');
    let historyRequest;
    let historyWorkshop;
    let historyRecords = [];
    let editingAllocation;
    const historyError = document.getElementById('allocationHistoryError');
    const allocationDate = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeZone: 'UTC' });

    function allocationPeriod({startDate, endDate}) {
        const start = allocationDate.format(new Date(startDate));
        const end = allocationDate.format(new Date(endDate));
        return escapeHtml(start === end ? start : `${start} – ${end}`);
    }

    document.getElementById('allocateFromHistory').addEventListener('click', () => {
        openAllocation(historyWorkshop.id, historyWorkshop.name);
    });

    async function openAllocationHistory(id, name) {
        historyWorkshop = {id, name};
        historyRecords = [];
        historyError.hidden = true;
        if (!allocationHistory.open) Dispatch.openDialog('allocationHistory');
        document.getElementById('allocationHistoryWorkshop').textContent = name;
        const rows = document.getElementById('allocationHistoryRows');
        rows.innerHTML = Dispatch.rowMessage(5, 'Loading allocations…');
        historyRequest?.abort();
        historyRequest = new AbortController();
        const {signal} = historyRequest;
        try {
            const response = await fetch(`/api/v1/admin/workshops/${id}/allocations`, {
                headers: { Authorization: `Bearer ${localStorage.getItem('api_token')}`, Accept: 'application/json' },
                signal,
            });
            if (!response.ok) throw new Error();
            const allocations = await response.json();
            if (signal.aborted) return;
            historyRecords = allocations;
            rows.innerHTML = allocations.length ? allocations.map(allocation => `
                <tr role="row">
                    <td role="cell"><strong>${escapeHtml(allocation.technician)}</strong></td>
                    <td role="cell" class="period-cell"><span class="cell-label" aria-hidden="true">Period</span>${allocationPeriod(allocation)}</td>
                    <td role="cell"><span class="status" data-status="${escapeHtml(allocation.status.toLowerCase())}">${escapeHtml(allocation.status)}</span></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Allocated by</span>${escapeHtml(allocation.allocatedBy ?? 'Unknown')}</td>
                    <td role="cell" class="actions-cell">${allocation.status === 'Cancelled' ? '' : `
                        <div class="row-actions">
                            <button class="button" type="button" aria-label="Edit dates for ${escapeHtml(allocation.technician)}" data-edit-allocation="${allocation.id}">Edit dates</button>
                            <button class="button quiet-danger" type="button" aria-label="Cancel allocation for ${escapeHtml(allocation.technician)}" data-cancel-allocation="${allocation.id}">Cancel allocation</button>
                        </div>`}</td>
                </tr>
            `).join('') : Dispatch.rowMessage(5, 'No technicians allocated.');
        } catch {
            if (!signal.aborted) rows.innerHTML = Dispatch.rowMessage(5, 'Could not load allocations. Close and reopen to retry.');
        }
    }

    allocationHistory.addEventListener('close', () => historyRequest?.abort());

    document.getElementById('allocationHistoryRows').addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button) return;
        const record = historyRecords.find(item => item.id === Number(button.dataset.editAllocation ?? button.dataset.cancelAllocation));
        if (!record) return;
        const {id, name} = historyWorkshop;
        if (button.dataset.editAllocation) {
            editingAllocation = record.id;
            allocationForm.reset();
            document.getElementById('allocationTitle').textContent = 'Edit allocation dates';
            document.getElementById('allocationWorkshop').textContent = `${name} · ${record.technician}`;
            technicianSelect.disabled = true;
            technicianSelect.closest('label').hidden = true;
            allocationStart.value = record.startDate;
            allocationEnd.min = record.startDate;
            allocationEnd.value = record.endDate;
            allocationError.hidden = true;
            allocationSave.disabled = false;
            allocationSave.textContent = 'Save dates';
            Dispatch.openDialog('allocationModal');
            return;
        }
        if (!await Dispatch.confirmAction({
            title: 'Cancel allocation?',
            message: `${record.technician} will be removed from this workshop assignment. The record will stay in allocation history.`,
            label: 'Cancel allocation',
            danger: true,
        })) return;
        button.disabled = true;
        try {
            const response = await fetch(`/api/v1/admin/workshops/${id}/allocations/${record.id}/cancel`, {
                method: 'POST',
                headers: { Authorization: `Bearer ${localStorage.getItem('api_token')}`, Accept: 'application/json' },
            });
            if (!response.ok) throw new Error((await response.json()).message || 'Could not cancel the allocation.');
            await openAllocationHistory(id, name);
        } catch (error) {
            historyError.textContent = error.message;
            historyError.hidden = false;
            button.disabled = false;
        }
    });

    const allocationForm = document.getElementById('allocationForm');
    const allocationDialog = document.getElementById('allocationModal');
    const allocationError = document.getElementById('allocationError');
    const allocationSave = document.getElementById('saveAllocation');
    const technicianSelect = document.getElementById('allocationTechnician');
    const allocationStart = document.getElementById('allocationStart');
    const allocationEnd = document.getElementById('allocationEnd');
    let allocationLoading = null;

    async function openAllocation(id, name) {
        editingAllocation = null;
        document.getElementById('allocationTitle').textContent = 'Allocate technician';
        technicianSelect.disabled = false;
        technicianSelect.closest('label').hidden = false;
        allocationForm.reset();
        allocationEnd.min = '';
        allocationError.hidden = true;
        allocationSave.disabled = true;
        allocationSave.textContent = 'Allocate technician';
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
        allocationSave.textContent = 'Saving…';
        try {
            const editing = editingAllocation !== null && editingAllocation !== undefined;
            const dates = { start_date: allocationStart.value, end_date: allocationEnd.value || allocationStart.value };
            const response = await Dispatch.saveStaffing(editing
                ? `/api/v1/admin/workshops/${historyWorkshop.id}/allocations/${editingAllocation}`
                : '/api/v1/admin/workshops/allocate', {
                method: editing ? 'PATCH' : 'POST',
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
            }, editing ? dates : {
                    workshop_id: Number(document.getElementById('allocationWorkshopId').value),
                    user_id: Number(technicianSelect.value),
                    ...dates,
            });
            if (!response) return;
            if (!response.ok) throw new Error((await response.json()).message || 'Could not save the allocation.');
            allocationDialog.close();
            if (allocationHistory.open) {
                await openAllocationHistory(historyWorkshop.id, historyWorkshop.name);
                return;
            }
            document.getElementById('allocationStatus').textContent = 'Technician allocated successfully.';
        } catch (error) {
            allocationError.textContent = error.message;
            allocationError.hidden = false;
        } finally {
            allocationSave.disabled = false;
            allocationSave.textContent = editingAllocation == null ? 'Allocate technician' : 'Save dates';
        }
    });

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    loadWorkshops();
</script>
@endsection
