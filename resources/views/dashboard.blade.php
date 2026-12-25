@extends('layouts.dispatch')
@section('title', 'Overview')

@section('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endsection

@section('content')
@include('dispatch.heading', ['heading' => 'Dispatch overview', 'description' => 'Review staffing, upcoming jobs and work that needs attention.'])
<p id="overview-error" class="message" role="status" hidden></p>
@include('dispatch.board')
<dl class="metrics panel" aria-label="Dispatch totals">
    <div><dt>Active jobs</dt><dd id="activeJobsCount">–</dd><span class="metric-sub">En route or in progress</span></div>
    <div><dt>Pending jobs</dt><dd id="pendingJobsCount">–</dd><span class="metric-sub">Awaiting dispatch</span></div>
    <div><dt>Technicians on duty</dt><dd id="onDutyTechsCount">–</dd><span class="metric-sub" id="completedJobsSub">Completed: <span id="completedJobsCount">–</span></span></div>
    <div><dt>Credited OT / Leaves</dt><dd id="overviewOtHours" class="metric-accent">–</dd><span class="metric-sub"><a href="/time-logs">Time &amp; OT</a> · <a href="/leaves" id="overviewPendingLeaves">Leaves</a></span></div>
</dl>
<section class="panel" style="margin-bottom: 16px;" aria-labelledby="live-shifts-heading">
    <div class="panel-heading">
        <div>
            <h2 id="live-shifts-heading">Live shifts &amp; recent time logs</h2>
            <p>Active technicians, assigned job, shift start/end times, and credited OT</p>
        </div>
        <a class="button" href="/time-logs">Open time &amp; audit</a>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Live shifts and recent time logs">
        <table style="min-width: 720px;">
            <thead>
                <tr>
                    <th scope="col">Technician</th>
                    <th scope="col">Job</th>
                    <th scope="col">Start – End (SL)</th>
                    <th scope="col" class="num-col">Worked</th>
                    <th scope="col" class="num-col">Credited OT</th>
                </tr>
            </thead>
            <tbody id="liveShiftsBody">
                <tr><td colspan="5" class="table-message">Loading shift activity…</td></tr>
            </tbody>
        </table>
    </div>
</section>
<section class="panel service-map-panel" aria-labelledby="map-heading">
    <div class="panel-heading">
        <div><h2 id="map-heading">Service map</h2><p id="map-site-count">Open job sites</p></div>
        <div class="actions service-map-actions">
            <button type="button" class="button" id="fit-service-map" disabled>Show all sites</button>
            <button type="button" class="button primary" id="expand-service-map" aria-haspopup="dialog" disabled>Expand map</button>
        </div>
    </div>
    <div id="service-map-preview">
        <div id="map" role="region" aria-label="Map of open job sites"></div>
    </div>
    <p id="map-note" class="map-note" role="status" hidden></p>
</section>
<dialog id="service-map-dialog" class="workflow-dialog service-map-dialog" aria-labelledby="expanded-map-heading">
    <div class="dialog-heading">
        <h2 id="expanded-map-heading">Service map</h2>
        <div class="actions service-map-actions">
            <button type="button" class="button" id="fit-expanded-map" disabled>Show all sites</button>
            @include('dispatch.dialog-close')
        </div>
    </div>
    <div id="expanded-map-viewport"></div>
</dialog>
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

        </div>
    </section>
    <section class="panel" aria-labelledby="breakdown-heading">
        <div class="panel-heading"><div><h2 id="breakdown-heading">Jobs by status</h2><p>All service jobs</p></div></div>
        <ul class="breakdown" id="status-breakdown"><li>Loading…</li></ul>
    </section>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('dispatch/correction.js') }}"></script>
<script src="{{ asset('dispatch/job-photos.js') }}"></script>
<script src="{{ asset('dispatch/board.js') }}"></script>
<script src="{{ asset('dispatch/overview.js') }}"></script>
@endsection
