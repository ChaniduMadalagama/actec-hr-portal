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
                <option value="cancelled">Cancelled</option>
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
<dialog id="job-photos-dialog" class="workflow-dialog dialog-wide photo-dialog" aria-labelledby="job-photos-title">
    <div class="dialog-heading">
        <h2 id="job-photos-title">Job photos</h2>
        @include('dispatch.dialog-close')
    </div>
    <div class="dialog-body">
        <p id="job-photos-status" class="secondary" role="status"></p>
        <ul id="job-photo-grid" class="job-photo-grid"></ul>
    </div>
</dialog>
<dialog id="dispatch-correction" class="workflow-dialog" aria-labelledby="dispatch-correction-title" aria-describedby="dispatch-correction-context">
    <div class="dialog-heading">
        <div><h2 id="dispatch-correction-title">Manage job</h2><p class="secondary" id="dispatch-correction-context"></p></div>
        @include('dispatch.dialog-close')
    </div>
    <form class="dialog-form" id="dispatch-correction-form">
        <div class="dialog-body dialog-fields">
            <label class="field">Action
                <select name="action"><option value="update">Edit schedule or assignment</option><option value="cancel">Cancel job</option></select>
            </label>
            <fieldset class="dialog-fields" id="dispatch-correction-fields" aria-label="Schedule and assignment">
                <label class="field">Scheduled time (Sri Lanka)<input name="scheduledAt" type="datetime-local" required></label>
                <label class="field">Assignment<select name="assignment"></select></label>
            </fieldset>
            <p class="secondary" id="dispatch-cancel-help" hidden>The job will be removed from the active queue and kept in job history.</p>
            <label class="field">Reason<textarea name="reason" maxlength="500" required aria-describedby="dispatch-reason-help"></textarea></label>
            <p id="dispatch-reason-help" class="secondary">The reason is saved with the dispatch change.</p>
            <p class="message" id="dispatch-correction-error" role="alert" hidden></p>
        </div>
        <div class="dialog-footer">
            <button type="button" class="button" id="close-dispatch-correction">Back</button>
            <button type="submit" class="button primary" disabled>Save changes</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script src="{{ asset('dispatch/jobs.js') }}"></script>
<script src="{{ asset('dispatch/job-photos.js') }}"></script>
@endsection
