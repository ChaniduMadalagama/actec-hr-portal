@extends('layouts.dispatch')
@section('title', 'Jobs')

@section('content')
@include('dispatch.heading', ['heading' => 'Jobs', 'description' => 'Find service jobs and review assignments, schedules and status.'])
<p class="message" id="jobs-error" role="status" hidden></p>
<section class="panel" aria-label="Service job queue">
    <div class="toolbar">
        <label class="field">Search jobs
            <input id="globalSearchInput" name="q" type="search" autocomplete="off" placeholder="Client, address, technician…">
        </label>
        <label class="field select">Status
            <select id="job-status" name="status">
                <option value="all">All statuses</option>
                <option value="pending">Pending</option>
                <option value="in-route">En route</option>
                <option value="in-progress">In progress</option>
                <option value="paused">Paused</option>
                <option value="completed">Completed</option>
            </select>
        </label>
        <label class="field select">Job type
            <select id="job-type" name="type">
                <option value="">All job types</option>
                <option value="personal">Personal</option>
                <option value="subcontract">Subcontract</option>
            </select>
        </label>
        <label class="field select">Category
            <select id="job-category" name="category">
                <option value="">All categories</option>
            </select>
        </label>
        <button type="button" class="button" id="retry-jobs" hidden>Retry</button>
    </div>
    <p class="scroll-hint">Scroll the table to see more columns.</p>
    <div class="table-scroll jobs-scroll" tabindex="0" role="region" aria-label="Job results">
        <table class="jobs-table">
            <thead><tr>
                <th scope="col">Job</th><th scope="col">Client</th><th scope="col">Service address</th>
                <th scope="col">Technician</th><th scope="col">Scheduled</th><th scope="col">Status</th>
            </tr></thead>
            <tbody id="jobsTableBody"><tr><td colspan="6" class="table-message">Loading jobs…</td></tr></tbody>
        </table>
    </div>
    <div class="table-footer">
        <span id="job-results" role="status"></span>
        <div class="actions" id="job-pagination" hidden>
            <button type="button" class="button" id="previous-jobs">Previous</button>
            <button type="button" class="button" id="next-jobs">Next</button>
        </div>
    </div>
</section>
<dialog id="job-photos-dialog" class="photo-dialog" aria-labelledby="job-photos-title">
    <div class="menu-heading">
        <h2 id="job-photos-title">Job photos</h2>
        <form method="dialog"><button class="button">Close</button></form>
    </div>
    <p id="job-photos-status" class="secondary" role="status"></p>
    <ul id="job-photo-grid" class="job-photo-grid"></ul>
</dialog>
@endsection

@section('scripts')
<script src="{{ asset('dispatch/jobs.js') }}"></script>
<script src="{{ asset('dispatch/job-photos.js') }}"></script>
@endsection
