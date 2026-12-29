@extends('admin.layouts.app')

@section('title', 'Agents & Permissions')
@section('page-heading', 'Agents & Permissions')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Agents & Permissions</h1>
            <p class="text-muted mb-0">Create agent accounts and control access to each project module.</p>
        </div>
        <button class="btn btn-primary" id="addAgentButton" type="button">
            <i class="bi bi-person-plus me-1"></i> Add Agent
        </button>
    </div>

    <div class="content-card p-3 p-lg-4">
        <div class="row g-3 align-items-end mb-3">
            <div class="col-md-6 col-xl-4">
                <label class="form-label" for="agentSearch">Search</label>
                <input class="form-control" id="agentSearch" type="search" placeholder="Name, email, or phone..." autocomplete="off">
            </div>
            <div class="col-md-3 col-xl-2">
                <label class="form-label" for="agentStatusFilter">Status</label>
                <select class="form-select" id="agentStatusFilter">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-md-3 col-xl-2">
                <label class="form-label" for="agentPerPage">Rows per page</label>
                <select class="form-select" id="agentPerPage">
                    <option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>Agent</th><th>Phone</th><th>Role</th><th>Module permissions</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody id="agentTableBody">
                    <tr><td colspan="6" class="text-center py-5 text-muted">Loading agents...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <small class="text-muted" id="agentPaginationInfo"></small>
            <ul class="pagination pagination-sm mb-0" id="agentPagination"></ul>
        </div>
    </div>
</div>

<div class="modal fade" id="agentModal" tabindex="-1" aria-labelledby="agentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <form id="agentForm">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="agentModalTitle">Add agent</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="agentFormError" role="alert"></div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label" for="agentName">Full name <span class="text-danger">*</span></label>
                            <input class="form-control" id="agentName" name="name" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="agentEmail">Email <span class="text-danger">*</span></label>
                            <input class="form-control" id="agentEmail" name="email" type="email" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="agentPhone">Phone</label>
                            <input class="form-control" id="agentPhone" name="phone" maxlength="20">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="agentPassword">Password <span class="text-danger" id="agentPasswordRequired">*</span></label>
                            <input class="form-control" id="agentPassword" name="password" type="password" minlength="12" autocomplete="new-password">
                            <div class="form-text" id="agentPasswordHint">Use at least 12 characters.</div>
                        </div>
                        <div class="col-md-6 d-none" id="agentPasswordConfirmationWrap">
                            <label class="form-label" for="agentPasswordConfirmation">Confirm password</label>
                            <input class="form-control" id="agentPasswordConfirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-2">
                        <div>
                            <h3 class="h6 mb-1">Module permissions</h3>
                            <p class="small text-muted mb-0">Choosing an action also grants that module’s view permission. Agent-management access is never delegated.</p>
                        </div>
                        <span class="badge text-bg-light" id="selectedPermissionCount">0 selected</span>
                    </div>
                    <div class="row g-3" id="agentPermissionGroups"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit" id="saveAgentButton">Create agent</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast" id="agentToast" role="status" aria-live="polite" aria-atomic="true">
        <div class="toast-body" id="agentToastMessage"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script>
    window.AGENT_MANAGEMENT = {
        data: @json(route('admin.agents.data')),
        base: @json(route('admin.agents.index')),
        permissions: @json($permissions)
    };
</script>
<script src="{{ asset('js/admin/agents.js') }}"></script>
@endpush
