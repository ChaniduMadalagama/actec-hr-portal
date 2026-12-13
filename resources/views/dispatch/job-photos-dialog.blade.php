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
