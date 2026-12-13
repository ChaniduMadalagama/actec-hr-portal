<section class="panel dispatch-board" aria-labelledby="dispatch-board-heading">
    <div class="panel-heading dispatch-board-heading">
        <div>
            <h2 id="dispatch-board-heading">Dispatch board</h2>
            <p id="dispatch-board-day">Sri Lanka time</p>
        </div>
        <div class="actions dispatch-board-actions">
            <span class="updated" id="last-updated"></span>
            <button type="button" class="button" id="refresh-overview">Refresh</button>
        </div>
    </div>
    <div class="dispatch-board-switch" role="group" aria-label="Dispatch board view">
        <button type="button" class="button" data-board-view="attention" aria-pressed="true">Needs attention <span id="attention-count"></span></button>
        <button type="button" class="button" data-board-view="schedule" aria-pressed="false">Schedule</button>
    </div>
    <div id="attention-filters" class="dispatch-board-filters" role="group" aria-label="Filter by issue">
        <button type="button" class="board-filter" data-board-issue="all" aria-pressed="true">All issues</button>
        <button type="button" class="board-filter" data-board-issue="overdue" aria-pressed="false">Overdue <span id="overdue-count"></span></button>
        <button type="button" class="board-filter" data-board-issue="unassigned" aria-pressed="false">Unassigned <span id="unassigned-count"></span></button>
        <button type="button" class="board-filter" data-board-issue="unaccepted" aria-pressed="false">Awaiting acceptance <span id="unaccepted-count"></span></button>
    </div>
    <div id="board-schedule-controls" class="dispatch-board-filters" hidden>
        <label class="field">Schedule date <input id="board-date" type="date"></label>
        <button type="button" class="button" id="board-today">Today</button>
        <label class="field">Group by <select id="board-group">
            <option value="assignment">Technician or team</option>
            <option value="time">Scheduled time</option>
        </select></label>
    </div>
    <div id="board-results" class="dispatch-board-results" aria-label="Dispatch board jobs">
        <p class="board-message">Loading dispatch board…</p>
    </div>
    <div class="table-footer">
        <span id="board-result-count" role="status"></span>
        <a href="/jobs">View all jobs</a>
    </div>
</section>

<dialog id="board-job-dialog" class="workflow-dialog dialog-wide" aria-labelledby="board-job-title">
    <div class="dialog-heading">
        <div><h2 id="board-job-title">Job details</h2><p class="secondary" id="board-job-context"></p></div>
        @include('dispatch.dialog-close')
    </div>
    <div class="dialog-body" id="board-job-body"></div>
    <div class="dialog-footer">
        <button type="button" class="button" id="board-job-photos">View photos</button>
        <button type="button" class="button primary" id="board-manage-job" hidden>Manage dispatch</button>
    </div>
</dialog>
@include('dispatch.job-photos-dialog')
@include('dispatch.correction-dialog')
