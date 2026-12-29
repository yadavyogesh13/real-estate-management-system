@extends('admin.layouts.app')

@section('title', 'Lead Management')

@section('content')

<div class="container-fluid px-0">

    {{-- Page heading --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="mb-1">Lead Management</h3>
            <p class="text-muted mb-0">Manage customers and sales enquiries.</p>
        </div>

        @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.create'))
            <button type="button" class="btn btn-primary" id="addLeadBtn">
                <i class="bi bi-plus-circle me-1"></i> Add Lead
            </button>
        @endif
    </div>

    {{-- Statistics --}}
    <div class="row g-3 mb-4">

        <div class="col-xl col-md-4 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Leads</div>
                    <h4 class="mb-0 mt-2" id="totalLeads">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">New Leads</div>
                    <h4 class="mb-0 mt-2 text-primary" id="newLeads">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Qualified Leads</div>
                    <h4 class="mb-0 mt-2 text-info" id="qualifiedLeads">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Converted Leads</div>
                    <h4 class="mb-0 mt-2 text-success" id="convertedLeads">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Lost Leads</div>
                    <h4 class="mb-0 mt-2 text-danger" id="lostLeads">0</h4>
                </div>
            </div>
        </div>

    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <div class="row g-3">

                <div class="col-xl-3 col-md-6">
                    <label class="form-label">Search</label>
                    <input type="search"
                           class="form-control"
                           id="leadSearch"
                           placeholder="Name, email or phone">
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="leadStatusFilter">
                        <option value="">All Statuses</option>
                    </select>
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Source</label>
                    <select class="form-select" id="leadSourceFilter">
                        <option value="">All Sources</option>
                    </select>
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Priority</label>
                    <select class="form-select" id="leadPriorityFilter">
                        <option value="">All Priorities</option>
                    </select>
                </div>

                <div class="col-xl-3 col-md-6">
                    <label class="form-label">Assigned Agent</label>
                    <select class="form-select" id="leadAgentFilter">
                        <option value="">All Agents</option>
                    </select>
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Listing Type</label>
                    <select class="form-select" id="leadListingTypeFilter">
                        <option value="">All Types</option>
                        <option value="sale">Sale</option>
                        <option value="rent">Rent</option>
                        <option value="lease">Lease</option>
                    </select>
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Date From</label>
                    <input type="date" class="form-control" id="leadDateFrom">
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Date To</label>
                    <input type="date" class="form-control" id="leadDateTo">
                </div>

                <div class="col-xl-2 col-md-6">
                    <label class="form-label">Rows per page</label>
                    <select class="form-select" id="leadPerPage">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <input
                        type="text"
                        id="savedFilterName"
                        class="form-control form-control-sm"
                        placeholder="Filter name"
                        style="max-width: 180px;"
                    >

                    <button type="button" id="saveLeadFilterBtn" class="btn btn-sm btn-outline-primary">
                        Save Current Filters
                    </button>

                    <select id="savedLeadFilters" class="form-select form-select-sm" style="max-width: 220px;">
                        <option value="">Saved filters...</option>
                    </select>

                    <button type="button" id="deleteSavedLeadFilterBtn" class="btn btn-sm btn-outline-danger">
                        Delete Saved Filter
                    </button>
                </div>

                <div class="col-xl-4 col-md-6 d-flex align-items-end gap-2">
                    <button type="button" class="btn btn-primary" id="applyLeadFilters">
                        <i class="bi bi-funnel me-1"></i> Apply Filters
                    </button>

                    <button type="button" class="btn btn-outline-secondary" id="resetLeadFilters">
                        Reset
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- Bulk Action Bar --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2">

                <span class="fw-semibold">
                    Selected: <span id="selectedLeadCount">0</span>
                </span>

                @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.assign'))
                    <select id="bulkAssignAgent" class="form-select form-select-sm" style="width: 190px;">
                        <option value="">Assign agent...</option>
                    </select>

                    <button type="button" id="bulkAssignBtn" class="btn btn-sm btn-primary" disabled>
                        Assign
                    </button>
                @endif

                @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.status.update'))
                    <select id="bulkStatus" class="form-select form-select-sm" style="width: 170px;">
                        <option value="">Change status...</option>
                        <option value="new">New</option>
                        <option value="contacted">Contacted</option>
                        <option value="qualified">Qualified</option>
                        <option value="visit_scheduled">Visit Scheduled</option>
                        <option value="negotiation">Negotiation</option>
                    </select>

                    <button type="button" id="bulkStatusBtn" class="btn btn-sm btn-outline-primary" disabled>
                        Update Status
                    </button>
                @endif

                @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.update'))
                    <select id="bulkPriority" class="form-select form-select-sm" style="width: 150px;">
                        <option value="">Change priority...</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>

                    <button type="button" id="bulkPriorityBtn" class="btn btn-sm btn-outline-primary" disabled>
                        Update Priority
                    </button>
                @endif

                @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.view'))
                    <button type="button" id="exportLeadsBtn" class="btn btn-sm btn-success ms-auto">
                        <i class="bi bi-download"></i> Export CSV
                    </button>
                @endif

            </div>
        </div>
    </div>

    {{-- Leads table --}}
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0">All Leads</h5>
            <button type="button" class="btn btn-sm btn-outline-primary" id="refreshLeadsBtn">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th width="40">
                                <input type="checkbox" id="selectAllLeads" class="form-check-input">
                            </th>
                            <th style="min-width:190px;">Customer</th>
                            <th style="min-width:140px;">Phone</th>
                            <th style="min-width:120px;">Source</th>
                            <th style="min-width:120px;">Budget</th>
                            <th style="min-width:130px;">Preferred Location</th>
                            <th style="min-width:130px;">Assigned Agent</th>
                            <th style="min-width:120px;">Priority</th>
                            <th style="min-width:140px;">Status</th>
                            <th style="min-width:130px;">Created</th>
                            <th style="min-width:100px;" class="text-end">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="leadTableBody">
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="spinner-border spinner-border-sm text-primary"></div>
                                <p class="text-muted mb-0 mt-2">Loading leads...</p>
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>
        </div>

        <div class="card-footer bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted" id="leadPaginationInfo">Loading...</small>

                <nav aria-label="Lead pagination">
                    <ul class="pagination pagination-sm mb-0" id="leadPagination"></ul>
                </nav>
            </div>
        </div>

    </div>

</div>

{{-- Add / Edit Lead Modal --}}
<div class="modal fade"
     id="leadModal"
     tabindex="-1"
     aria-labelledby="leadModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable lead-modal-dialog">

        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="leadModalLabel">Add Lead</h5>
                    <small class="text-muted">
                        Enter customer enquiry and property preferences.
                    </small>
                </div>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <div class="modal-body">
                @include('admin.leads.partials.form')
            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="submit"
                        form="leadForm"
                        class="btn btn-primary"
                        id="saveLeadBtn">

                    <span class="save-lead-text">
                        <i class="bi bi-check-circle me-1"></i>
                        Save Lead
                    </span>

                    <span class="save-lead-loading d-none">
                        <span class="spinner-border spinner-border-sm me-1"></span>
                        Saving...
                    </span>
                </button>
            </div>

        </div>
    </div>
</div>

{{-- Toast --}}
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1090;">
    <div id="leadToast" class="toast align-items-center border-0 text-bg-danger"
         role="alert" aria-live="assertive" aria-atomic="true">

        <div class="d-flex">
            <div class="toast-body" id="leadToastMessage"></div>

            <button type="button"
                    class="btn-close btn-close-white me-2 m-auto"
                    data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    #leadTableBody td {
        vertical-align: middle;
    }

    .lead-status,
    .lead-priority {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .lead-status-new { background: #e7f1ff; color: #0d6efd; }
    .lead-status-contacted { background: #fff3cd; color: #856404; }
    .lead-status-qualified { background: #cff4fc; color: #055160; }
    .lead-status-visit_scheduled { background: #e2d9f3; color: #432874; }
    .lead-status-negotiation { background: #ffe5d0; color: #984c0c; }
    .lead-status-converted { background: #d1e7dd; color: #0f5132; }
    .lead-status-lost { background: #f8d7da; color: #842029; }

    .lead-priority-low { background: #e2e3e5; color: #41464b; }
    .lead-priority-medium { background: #cff4fc; color: #055160; }
    .lead-priority-high { background: #fff3cd; color: #856404; }
    .lead-priority-urgent { background: #f8d7da; color: #842029; }

    .lead-customer-name {
        font-weight: 600;
        color: #212529;
    }

    .lead-customer-email {
        font-size: 12px;
        color: #6c757d;
    }

    #leadModal .lead-modal-dialog {
        max-width: 95%;
        height: calc(100vh - 30px);
        margin: 15px auto;
    }

    #leadModal .modal-content {
        height: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    #leadModal .modal-header,
    #leadModal .modal-footer {
        flex-shrink: 0;
        background: #fff;
    }

    #leadModal .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 24px;
    }

    @media (max-width: 767px) {
        #leadModal .lead-modal-dialog {
            max-width: 100%;
            height: 100%;
            margin: 0;
        }

        #leadModal .modal-content {
            border-radius: 0;
        }

        #leadModal .modal-body {
            padding: 15px;
        }
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script>
    window.CAN_UPDATE_LEADS = @json(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.update'));
</script>
<script src="{{ asset('js/admin/leads.js') }}"></script>
<script src="{{ asset('js/admin/lead-bulk-actions.js') }}"></script>
@endpush