@extends('layouts.dispatch')
@section('title', 'Overview')

@section('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Dispatch overview', 'description' => 'Monitor the service queue and technician availability.'])
<p id="overview-error" class="message" role="status" hidden></p>
<dl class="metrics panel" aria-label="Dispatch totals">
    <div><dt>Active jobs</dt><dd id="activeJobsCount">–</dd></div>
    <div><dt>Pending jobs</dt><dd id="pendingJobsCount">–</dd></div>
    <div><dt>Completed jobs</dt><dd id="completedJobsCount">–</dd></div>
    <div><dt>Technicians on duty</dt><dd id="onDutyTechsCount">–</dd></div>
</dl>
<div class="overview-grid">
    <section class="panel" aria-labelledby="queue-heading">
        <div class="panel-heading">
            <div><h2 id="queue-heading">Open service jobs</h2><p>Pending, en route, in progress and paused</p></div>
            <a class="button" href="/jobs">View all jobs</a>
        </div>
        <div class="toolbar">
            <label class="field">Search open jobs
                <input id="globalSearchInput" name="q" type="search" autocomplete="off" placeholder="Client, address, technician…">
            </label>
        </div>
        <div class="table-scroll overview-table" tabindex="0" role="region" aria-label="Open job results">
            <table>
                <thead><tr><th scope="col">Job</th><th scope="col">Client</th><th scope="col">Technician</th><th scope="col">Status</th><th scope="col">Scheduled</th></tr></thead>
                <tbody id="activeJobsTableBody"><tr><td colspan="5" class="table-message">Loading open jobs…</td></tr></tbody>
            </table>
        </div>
        <div class="table-footer">
            <span id="queue-results" role="status"></span>
            <div class="actions"><span class="updated" id="last-updated"></span><button type="button" class="button" id="refresh-overview">Refresh</button></div>
        </div>
    </section>
    <div class="side-panels">
        <section class="panel" aria-labelledby="breakdown-heading">
            <div class="panel-heading"><div><h2 id="breakdown-heading">Jobs by status</h2><p>All service jobs</p></div></div>
            <ul class="breakdown" id="status-breakdown"><li>Loading…</li></ul>
        </section>
        <section class="panel" aria-labelledby="map-heading">
            <div class="panel-heading"><div><h2 id="map-heading">Service map</h2><p>Open job sites</p></div></div>
            <div id="map" aria-label="Map of open job sites"></div>
            <p id="map-note" class="map-note" hidden></p>
        </section>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('dispatch/overview.js') }}"></script>
@endsection
