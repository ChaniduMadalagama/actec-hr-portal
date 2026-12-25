@extends('layouts.dispatch')
@section('title', 'Leave requests')

@section('header-actions')
<button type="button" class="button" id="reload-leaves">Refresh</button>
@endsection

@section('content')
@include('dispatch.heading', [
    'heading' => 'Leave requests',
    'description' => 'Review annual, casual, and medical leave requests from technicians.',
])
<p class="message" id="leave-error" role="alert" hidden></p>

<dl class="metrics panel" aria-label="Leave summary">
    <div>
        <dt>Pending review</dt>
        <dd id="leave-pending-count" class="metric-accent">–</dd>
        <span class="metric-sub">Awaiting decision</span>
    </div>
    <div>
        <dt>Approved</dt>
        <dd id="leave-approved-count">–</dd>
        <span class="metric-sub">Scheduled off-duty</span>
    </div>
    <div>
        <dt>Rejected</dt>
        <dd id="leave-rejected-count">–</dd>
        <span class="metric-sub">Declined requests</span>
    </div>
    <div>
        <dt>Total requests</dt>
        <dd id="leave-total-count">–</dd>
        <span class="metric-sub">All recorded</span>
    </div>
</dl>

<section class="panel" aria-label="Technician leave requests">
    <div class="toolbar">
        @include('dispatch.search', ['label' => 'Search leaves', 'placeholder' => 'Technician or reason…'])
        <label class="field select">Status
            <select id="leave-status">
                <option value="">All requests</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </label>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Leave results">
        <table style="min-width: 760px;">
            <thead>
                <tr>
                    <th scope="col">Technician</th>
                    <th scope="col">Type</th>
                    <th scope="col">Dates</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="num-col">Review</th>
                </tr>
            </thead>
            <tbody id="leaves-body">
                <tr><td colspan="6" class="table-message">Loading requests…</td></tr>
            </tbody>
        </table>
    </div>
    <div class="table-footer"><span id="leave-notice" role="status"></span></div>
</section>

<dialog id="leave-review" class="workflow-dialog" aria-labelledby="leave-review-title" aria-describedby="leave-review-context">
    <div class="dialog-heading">
        <h2 id="leave-review-title">Review leave</h2>
        @include('dispatch.dialog-close')
    </div>
    <div class="dialog-body dialog-fields">
        <p id="leave-review-context"></p>
        <p class="message" role="alert" id="leave-review-error" hidden></p>
    </div>
    <div class="dialog-footer">
        <form method="dialog"><button class="button" autofocus>Back</button></form>
        <button type="button" class="button primary" id="confirm-leave-review">Confirm</button>
    </div>
</dialog>
@endsection

@section('scripts')
<script src="{{ asset('dispatch/leaves.js') }}"></script>
@endsection
