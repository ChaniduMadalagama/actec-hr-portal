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
