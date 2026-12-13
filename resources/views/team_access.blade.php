@extends('layouts.dispatch')
@section('title', 'Team access')
@section('content')
<div class="page-heading">
    <div><h1>Team access</h1><p>Manage administrator accounts for the dashboard and mobile app.</p></div>
    <button class="button primary" type="button" id="add-admin">Add administrator</button>
</div>

<p class="message" id="admins-error" role="alert" hidden></p>
<section class="panel" aria-labelledby="admin-list-heading">
    <div class="panel-heading">
        <h2 id="admin-list-heading">Administrators</h2>
        <button class="button" type="button" id="reload-admins">Refresh</button>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Administrator accounts">
        <table>
            <thead><tr><th scope="col">Name</th><th scope="col">Username</th><th scope="col">Email</th></tr></thead>
            <tbody id="admins-body"><tr><td class="table-message" colspan="3">Loading administrators…</td></tr></tbody>
        </table>
    </div>
    <div class="table-footer"><span id="admins-status" role="status"></span></div>
</section>

<dialog class="workflow-dialog" id="create-admin" aria-labelledby="create-admin-title" aria-describedby="admin-access-note">
    <div class="dialog-heading">
        <div>
            <h2 id="create-admin-title">Add administrator</h2>
            <p class="secondary" id="admin-access-note">This account can manage dispatch and create other administrators.</p>
        </div>
        @include('dispatch.dialog-close')
    </div>
    <form class="dialog-form" id="create-admin-form">
        <div class="dialog-body dialog-fields">
            <label class="field">Full name<input name="name" required maxlength="255" autocomplete="off"></label>
            <label class="field">Email<input name="email" type="email" required maxlength="255" autocomplete="off"></label>
            <label class="field">Username<input name="username" required maxlength="64" aria-describedby="admin-username-help" autocomplete="off" autocapitalize="none" spellcheck="false"></label>
            <p id="admin-username-help" class="secondary">Use letters, numbers, dashes or underscores.</p>
            <p class="message" id="create-admin-error" role="alert" hidden></p>
        </div>
        <div class="dialog-footer">
            <button class="button" type="button" id="back-from-admin-form">Back</button>
            <button class="button primary" type="submit">Create administrator</button>
        </div>
    </form>
</dialog>

<dialog class="workflow-dialog" id="admin-credentials" aria-labelledby="admin-credentials-title" aria-describedby="admin-credentials-help">
    <div class="dialog-heading"><h2 id="admin-credentials-title">Administrator created</h2></div>
    <div class="dialog-body dialog-fields">
        <p id="admin-credentials-help">Share these credentials securely. The initial password is shown here once. Ask the administrator to change it after signing in.</p>
        <label class="field">Username<input id="new-admin-username" readonly></label>
        <label class="field">Initial password<input id="new-admin-password" readonly autocomplete="off" spellcheck="false"></label>
        <p id="credential-feedback" class="secondary" role="status"></p>
    </div>
    <div class="dialog-footer">
        <form method="dialog"><button class="button">Done</button></form>
        <button class="button primary" id="copy-admin-credentials" type="button">Copy credentials</button>
    </div>
</dialog>
@endsection

@section('scripts')
<script src="{{ asset('dispatch/team-access.js') }}"></script>
@endsection
