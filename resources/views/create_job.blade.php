@extends('layouts.dispatch')

@section('title', 'New dispatch')
@section('admin-utilities', '1')

@section('styles')
<!-- Leaflet Map CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
@endsection

@section('content')
<!-- Map Selection Modal at root level to prevent clipping -->
<dialog id="mapModal" class="admin-dialog" aria-labelledby="map-modal-title">
    <div class="dialog-content w-full max-w-4xl rounded-lg overflow-hidden flex flex-col border border-outline-variant map-dialog-content">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-outline-variant flex items-center justify-between bg-surface-container-low">
            <div>
                <h3 id="map-modal-title" class="text-headline-sm text-on-surface font-bold text-lg">Pick Service Location</h3>
                <p class="text-xs text-outline">Search or drag the pin to mark the exact service coordinates.</p>
            </div>
            <button type="button" onclick="closeMapModal()" class="text-outline hover:text-white transition-colors flex items-center justify-center p-2 rounded-md hover:bg-white/5" aria-label="Close">
                <span aria-hidden="true" class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>
        <!-- Modal Body (Map Container) -->
        <div class="flex-grow relative bg-surface-container-low">
            <div id="modalMap" class="w-full h-full"></div>
            <!-- Floating Address Search Input -->
            <div class="absolute map-select-search z-[1000] flex gap-2 max-w-md">
                <input name="modalSearchAddress" id="modalSearchAddress" type="search" aria-label="Search address in Sri Lanka" autocomplete="off" placeholder="Search address in Sri Lanka…" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface text-sm focus:ring-2 focus:ring-secondary focus:border-transparent outline-none" onkeydown="if(event.key === 'Enter') { event.preventDefault(); searchModalAddress(); }" />
                <button type="button" onclick="searchModalAddress()" aria-label="Search address" class="bg-secondary text-on-secondary px-4 rounded-lg font-semibold text-sm hover:brightness-105 active:scale-95 flex items-center justify-center shrink-0">
                    <span aria-hidden="true" class="material-symbols-outlined text-sm">search</span>
                </button>
            </div>
        </div>
        <!-- Modal Footer -->
        <div class="px-6 py-4 border-t border-outline-variant bg-surface-container-low flex items-center justify-between">
            <div class="text-left max-w-md">
                <p id="modalCoordsText" class="text-xs text-secondary font-bold">Coords: 6.927100, 79.861200</p>
                <p id="modalAddressText" class="text-[11px] text-outline truncate mt-0.5">Colombo, Sri Lanka</p>
            </div>
            <button type="button" onclick="confirmMapSelection()" class="bg-secondary text-on-secondary px-6 py-2.5 rounded-lg font-bold text-sm hover:brightness-105 active:scale-95 flex items-center gap-2">
                <span aria-hidden="true" class="material-symbols-outlined text-[18px]">check_circle</span> Confirm Location
            </button>
        </div>
    </div>
</dialog>

<form id="jobDispatchForm" onsubmit="handleJobDispatch(event)">
    <div class="max-w-6xl mx-auto">
        <div class="page-heading form-title">
            <div><h1>New dispatch</h1><p>Enter the service details, schedule and assignment.</p></div>
            <div class="actions">
                <a href="/dashboard" class="button">Cancel</a>
                <button type="submit" class="button primary">Save &amp; dispatch</button>
            </div>
        </div>

        <!-- Service details and dispatch assignment -->
        <div class="form-layout">
            <!-- Left Column: Primary Info -->
            <div class="flex flex-col gap-4">
                <!-- Section 1: Client Info & Map -->
                <div class="panel rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-outline-variant bg-surface-container-low flex items-center gap-2">
                        <span aria-hidden="true" class="material-symbols-outlined text-secondary">person_pin_circle</span>
                        <h2 class="text-headline-sm font-semibold text-on-surface">Client Information</h2>
                    </div>
                    <div class="form-section grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="flex flex-col gap-4">
                            <div>
                                <label class="block text-label-caps text-on-surface-variant mb-1" for="clientName">Client name</label>
                                <input name="clientName" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="clientName" placeholder="e.g. Anderson Residence" required type="text" />
                            </div>
                            <div>
                                <label class="block text-label-caps text-on-surface-variant mb-1" for="clientPhone">Phone number</label>
                                <input name="clientPhone" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="clientPhone" placeholder="+1 (555) 000-0000" required type="tel" />
                            </div>
                            <div>
                                <label class="block text-label-caps text-on-surface-variant mb-1" for="serviceAddress">Service address</label>
                                <div class="relative">
                                    <input name="serviceAddress" class="w-full bg-surface-container-low border border-outline-variant rounded-lg pl-4 pr-10 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="serviceAddress" placeholder="Colombo, Sri Lanka" required type="text" />
                                    <button type="button" onclick="openMapModal()" aria-label="Pick service location" class="absolute right-2 top-2 text-secondary hover:text-white transition-colors flex items-center justify-center p-1 hover:bg-white/5 rounded">
                                        <span aria-hidden="true" class="material-symbols-outlined">my_location</span>
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-label-caps text-on-surface-variant mb-1 text-[10px]" for="latitude">Latitude (optional)</label>
                                    <input name="latitude" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-xs" id="latitude" placeholder="e.g. 6.9271" type="number" step="any" readonly />
                                </div>
                                <div>
                                    <label class="block text-label-caps text-on-surface-variant mb-1 text-[10px]" for="longitude">Longitude (optional)</label>
                                    <input name="longitude" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-3 py-2 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-xs" id="longitude" placeholder="e.g. 79.8612" type="number" step="any" readonly />
                                </div>
                            </div>
                        </div>
                        <!-- Geolocation Map Preview Thumbnail Card -->
                        <div class="relative h-full min-h-[260px] rounded-lg border border-outline-variant overflow-hidden cursor-pointer group hover:border-secondary/40 transition-colors">
                            <div id="previewMap" class="w-full h-full min-h-[260px] opacity-75 group-hover:opacity-90 transition-opacity"></div>
                            <div class="absolute inset-0 bg-white/25 transition-colors flex items-center justify-center">
                                <button type="button" class="button z-[999]" onclick="openMapModal()">
                                    <span aria-hidden="true" class="material-symbols-outlined text-[16px]">map</span>
                                    Pick on map
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: AC Issue Details -->
                <div class="panel rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-outline-variant bg-surface-container-low flex items-center gap-2">
                        <span aria-hidden="true" class="material-symbols-outlined text-secondary">ac_unit</span>
                        <h2 class="text-headline-sm font-semibold text-on-surface">Service Requirements</h2>
                    </div>
                    <div class="form-section flex flex-col gap-6">
                        <div>
                            <label class="block text-label-caps text-on-surface-variant mb-1" for="issueDescription">Issue description</label>
                            <textarea name="issueDescription" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none resize-none text-sm" id="issueDescription" placeholder="Provide details of the AC unit malfunction or service requirements..." required rows="4"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-label-caps text-on-surface-variant mb-1" for="jobType">Job type</label>
                                <select name="jobType" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="jobType">
                                    <option value="personal">Personal Job</option>
                                    <option value="subcontract">Subcontract Job</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-label-caps text-on-surface-variant mb-1" for="category">Category</label>
                                <input name="category" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="category" placeholder="e.g. Repair, Cleaning, Installation" type="text" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Scheduling & Assignment -->
            <div class="flex flex-col gap-4">
                <!-- Section 3: Scheduling -->
                <div class="panel rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-outline-variant bg-surface-container-low flex items-center gap-2">
                        <span aria-hidden="true" class="material-symbols-outlined text-secondary">calendar_today</span>
                        <h2 class="text-headline-sm font-semibold text-on-surface">Schedule</h2>
                    </div>
                    <div class="form-section flex flex-col gap-4">
                        <div>
                            <label class="block text-label-caps text-on-surface-variant mb-1" for="scheduledAt">SCHEDULED DATE &amp; TIME (SRI LANKA)</label>
                            <input name="scheduledAt" class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-2.5 text-on-surface focus:ring-2 focus:ring-secondary focus:border-transparent outline-none text-sm" id="scheduledAt" required type="datetime-local" />
                        </div>
                    </div>
                </div>

                <!-- Section 4: Assignment -->
                <div class="panel rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-outline-variant bg-surface-container-low flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span aria-hidden="true" class="material-symbols-outlined text-secondary">engineering</span>
                            <h2 class="text-headline-sm font-semibold text-on-surface">Assignment</h2>
                        </div>
                    </div>

                    <div class="border-b border-outline-variant flex">
                        <button type="button" class="flex-1 py-3 text-sm font-bold border-b-2 border-secondary text-secondary" id="tabTechsBtn" aria-pressed="true" onclick="switchAssignTab('techs')">Technicians</button>
                        <button type="button" class="flex-1 py-3 text-sm font-bold border-b-2 border-transparent text-on-surface-variant hover:text-white transition-colors" id="tabTeamsBtn" aria-pressed="false" onclick="switchAssignTab('teams')">Teams</button>
                    </div>

                    <div class="p-4 flex flex-col gap-2 max-h-[320px] overflow-y-auto custom-scrollbar" id="techSelectList">
                        <p class="text-sm text-outline p-4 text-center">Loading technicians…</p>
                    </div>

                    <div class="p-4 flex flex-col gap-2 max-h-[320px] overflow-y-auto custom-scrollbar hidden" id="teamSelectList">
                        <p class="text-sm text-outline p-4 text-center">Loading teams…</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<!-- Leaflet Map JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    // Selected coordinates (Default: Colombo, Sri Lanka)
    let selectedLat = 6.9271;
    let selectedLng = 79.8612;
    let selectedAddress = 'Colombo, Sri Lanka';

    // Initialize Preview (Thumbnail) Map - Interactivity disabled
    let previewMap = window.L ? L.map('previewMap', {
        zoomControl: false,
        dragging: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        boxZoom: false,
        touchZoom: false
    }).setView([selectedLat, selectedLng], 13) : null;

    if (previewMap) L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(previewMap);

    const previewMarker = previewMap ? L.marker([selectedLat, selectedLng]).addTo(previewMap) : null;

    // Initialize Modal (Large) Map
    let modalMap;
    let modalMarker;

    function initModalMap() {
        if (modalMap) return;

        modalMap = L.map('modalMap').setView([selectedLat, selectedLng], 14);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(modalMap);

        modalMarker = L.marker([selectedLat, selectedLng], { draggable: true }).addTo(modalMap);

        // Update modal metrics when dragging
        modalMarker.on('dragend', function (e) {
            let position = modalMarker.getLatLng();
            updateModalStatus(position.lat, position.lng);
        });

        // Click to place marker on modal map
        modalMap.on('click', function (e) {
            modalMarker.setLatLng(e.latlng);
            updateModalStatus(e.latlng.lat, e.latlng.lng);
        });
    }

    function updateModalStatus(lat, lng) {
        document.getElementById('modalCoordsText').innerText = `Coords: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
        reverseGeocodeModal(lat, lng);
    }

    async function reverseGeocodeModal(lat, lng) {
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`);
            const data = await res.json();
            if (data && data.display_name) {
                document.getElementById('modalAddressText').innerText = data.display_name;
            }
        } catch (err) {
            console.error(err);
        }
    }

    function openMapModal() {
        if (!window.L) {
            alert('The map could not load. You can still enter the service address.');
            return;
        }
        Dispatch.openDialog('mapModal');

        // Init map delayed to guarantee viewport rendering size is set
        setTimeout(() => {
            if (!document.getElementById('mapModal').open) return;
            initModalMap();
            modalMap.invalidateSize();
            modalMap.setView([selectedLat, selectedLng], 14);
            modalMarker.setLatLng([selectedLat, selectedLng]);
            document.getElementById('modalCoordsText').innerText = `Coords: ${selectedLat.toFixed(6)}, ${selectedLng.toFixed(6)}`;
            document.getElementById('modalAddressText').innerText = selectedAddress;
        }, 100);
    }

    function closeMapModal() {
        document.getElementById('mapModal').close();
    }

    function confirmMapSelection() {
        const position = modalMarker.getLatLng();
        selectedLat = position.lat;
        selectedLng = position.lng;
        selectedAddress = document.getElementById('modalAddressText').innerText;

        // Update Form Inputs
        document.getElementById('latitude').value = selectedLat.toFixed(6);
        document.getElementById('longitude').value = selectedLng.toFixed(6);
        document.getElementById('serviceAddress').value = selectedAddress;

        // Update Small Preview Map
        previewMap.setView([selectedLat, selectedLng], 13);
        previewMarker.setLatLng([selectedLat, selectedLng]);

        closeMapModal();
    }

    // Modal Geocoding search address field
    async function searchModalAddress() {
        const query = document.getElementById('modalSearchAddress').value;
        if (!query || query.length < 3) return;

        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query + ', Sri Lanka')}`);
            const data = await res.json();
            if (data && data.length > 0) {
                const first = data[0];
                const lat = parseFloat(first.lat);
                const lng = parseFloat(first.lon);

                modalMarker.setLatLng([lat, lng]);
                modalMap.panTo([lat, lng]);
                updateModalStatus(lat, lng);
            } else {
                alert('Location not found in Sri Lanka. Try refinement.');
            }
        } catch (err) {
            console.error('Geocoding error:', err);
        }
    }

    async function loadTechnicians() {
        const token = localStorage.getItem('api_token');
        try {
            const [techRes, teamRes] = await Promise.all([
                fetch('/api/v1/admin/users/technicians', { headers: { 'Authorization': `Bearer ${token}` } }),
                fetch('/api/v1/admin/teams', { headers: { 'Authorization': `Bearer ${token}` } })
            ]);

            if (techRes.ok) {
                const techs = await techRes.json();
                renderTechOptions(techs);
            }
            if (teamRes.ok) {
                const teamsData = await teamRes.json();
                renderTeamOptions(teamsData);
            }
        } catch (err) {
            console.error('Error loading data:', err);
        }
    }

    function switchAssignTab(tab) {
        document.getElementById('tabTechsBtn').setAttribute('aria-pressed', tab === 'techs');
        document.getElementById('tabTeamsBtn').setAttribute('aria-pressed', tab === 'teams');
        if (tab === 'techs') {
            document.getElementById('techSelectList').classList.remove('hidden');
            document.getElementById('teamSelectList').classList.add('hidden');
            document.getElementById('tabTechsBtn').classList.replace('border-transparent', 'border-secondary');
            document.getElementById('tabTechsBtn').classList.replace('text-on-surface-variant', 'text-secondary');
            document.getElementById('tabTeamsBtn').classList.replace('border-secondary', 'border-transparent');
            document.getElementById('tabTeamsBtn').classList.replace('text-secondary', 'text-on-surface-variant');

            // Clear team selections
            document.querySelectorAll('input[name="assignedTeam"]').forEach(el => el.checked = false);
        } else {
            document.getElementById('teamSelectList').classList.remove('hidden');
            document.getElementById('techSelectList').classList.add('hidden');
            document.getElementById('tabTeamsBtn').classList.replace('border-transparent', 'border-secondary');
            document.getElementById('tabTeamsBtn').classList.replace('text-on-surface-variant', 'text-secondary');
            document.getElementById('tabTechsBtn').classList.replace('border-secondary', 'border-transparent');
            document.getElementById('tabTechsBtn').classList.replace('text-secondary', 'text-on-surface-variant');

            // Clear tech selections
            document.querySelectorAll('input[name="assignedTo"]').forEach(el => el.checked = false);
        }
    }

    function renderTechOptions(techs) {
        const list = document.getElementById('techSelectList');
        if (techs.length === 0) {
            list.innerHTML = `<p class="text-sm text-outline p-4 text-center">No technicians available.</p>`;
            return;
        }

        list.innerHTML = techs.map(tech => {
            const statusLabel = tech.currentStatus === 'on_duty'
                ? `<span class="px-2 py-1 bg-emerald-500/10 text-emerald-800 text-[9px] font-bold rounded border border-emerald-500/20">DUTY</span>`
                : `<span class="px-2 py-1 bg-surface-container-low text-on-surface-variant text-[9px] font-bold rounded border border-outline-variant">OFFLINE</span>`;

            return `
                <label class="flex items-center justify-between p-3 border border-outline-variant rounded-lg hover:bg-white/[0.02] cursor-pointer group" onchange="switchAssignTab('techs')">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="assignedTo" value="${tech.id}" class="focus:ring-secondary text-secondary bg-surface-container-low border-outline-variant" />
                        <div>
                            <div class="text-body-md font-semibold text-on-surface">${escapeHtml(tech.name)}</div>
                            <div class="text-xs text-on-surface-variant">@${escapeHtml(tech.username)}</div>
                        </div>
                    </div>
                    ${statusLabel}
                </label>
            `;
        }).join('');
    }

    function renderTeamOptions(teams) {
        const list = document.getElementById('teamSelectList');
        if (teams.length === 0) {
            list.innerHTML = `<p class="text-sm text-outline p-4 text-center">No teams available.</p>`;
            return;
        }

        list.innerHTML = teams.map(team => {
            const count = team.members ? team.members.length : 0;
            return `
                <label class="flex items-center justify-between p-3 border border-outline-variant rounded-lg hover:bg-white/[0.02] cursor-pointer group" onchange="switchAssignTab('teams')">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="assignedTeam" value="${team.id}" class="focus:ring-secondary text-secondary bg-surface-container-low border-outline-variant" />
                        <div>
                            <div class="text-body-md font-semibold text-on-surface">${escapeHtml(team.name)}</div>
                            <div class="text-xs text-on-surface-variant">${count} members</div>
                        </div>
                    </div>
                </label>
            `;
        }).join('');
    }

    async function handleJobDispatch(event) {
        event.preventDefault();
        const token = localStorage.getItem('api_token');
        const submitBtn = event.target.querySelector('button[type="submit"]');
        submitBtn.innerHTML = '<span aria-hidden="true" class="material-symbols-outlined animate-spin text-sm">sync</span> Dispatching…';
        submitBtn.disabled = true;

        const clientName = document.getElementById('clientName').value;
        const clientPhone = document.getElementById('clientPhone').value;
        const serviceAddress = document.getElementById('serviceAddress').value;
        const latitude = document.getElementById('latitude').value;
        const longitude = document.getElementById('longitude').value;
        const issueDescription = document.getElementById('issueDescription').value;
        const scheduledAt = document.getElementById('scheduledAt').value + ':00+05:30';
        const jobType = document.getElementById('jobType').value;
        const category = document.getElementById('category').value;

        const selectedTech = document.querySelector('input[name="assignedTo"]:checked');
        const assignedTo = selectedTech ? selectedTech.value : null;

        const selectedTeam = document.querySelector('input[name="assignedTeam"]:checked');
        const teamId = selectedTeam ? selectedTeam.value : null;

        try {
            const response = await Dispatch.saveStaffing('/api/v1/admin/jobs', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
            }, {
                    clientName,
                    clientPhone,
                    serviceAddress,
                    latitude,
                    longitude,
                    issueDescription,
                    scheduledAt,
                    assignedTo,
                    teamId,
                    jobType,
                    category
            });
            if (!response) return;

            if (response.ok) {
                window.location.href = '/dashboard';
            } else {
                const errData = await response.json();
                alert(errData.message || 'Failed to dispatch job.');
            }
        } catch (err) {
            console.error(err);
            alert('Server error creating dispatch job.');
        } finally {
            submitBtn.innerHTML = '<span aria-hidden="true" class="material-symbols-outlined text-[20px]">save</span> Save &amp; dispatch';
            submitBtn.disabled = false;
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // Set default date to today
    document.getElementById('scheduledAt').value = Dispatch.toScheduleInput(new Date());

    // Initial load
    loadTechnicians();
</script>
@endsection
