@extends('layouts.dispatch')
@section('title', 'Leave requests')
@section('content')
<div class="page-heading">
    <div><h1>Leave requests</h1><p>Review annual, casual and medical leave from technicians.</p></div>
    <button type="button" class="button" id="reload-leaves">Refresh</button>
</div>
<p class="message" id="leave-error" role="alert" hidden></p>
<section class="panel" aria-label="Technician leave requests">
    <div class="toolbar">
        <label class="field select">Status
            <select id="leave-status">
                <option value="">All requests</option><option value="pending">Pending</option>
                <option value="approved">Approved</option><option value="rejected">Rejected</option>
            </select>
        </label>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Leave results">
        <table>
            <thead><tr><th scope="col">Technician</th><th scope="col">Type</th><th scope="col">Dates</th><th scope="col">Reason</th><th scope="col">Status</th><th scope="col">Review</th></tr></thead>
            <tbody id="leaves-body"><tr><td colspan="6" class="table-message">Loading requests…</td></tr></tbody>
        </table>
    </div>
    <div class="table-footer"><span id="leave-notice" role="status"></span></div>
</section>
<dialog id="leave-review" aria-labelledby="leave-review-title">
    <div class="menu-heading"><h2 id="leave-review-title">Review leave</h2></div>
    <p class="secondary" id="leave-review-context"></p>
    <div class="actions" style="margin-top:12px">
        <form method="dialog"><button class="button">Cancel</button></form>
        <button type="button" class="button primary" id="confirm-leave-review">Confirm</button>
    </div>
    <p class="message" role="alert" id="leave-review-error" hidden></p>
</dialog>
@endsection
@section('scripts')
<script src="{{ asset('dispatch/leaves.js') }}"></script>
@endsection
