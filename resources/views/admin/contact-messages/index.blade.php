
@extends('admin.layouts.app')

@section('title', 'Contact Messages')

@section('content')
<div class="container-fluid">

    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Contact Messages</h4>
            <p class="text-muted mb-0">Manage enquiries received from the website.</p>
        </div>
    </div>

    {{-- Statistics --}}
    <div class="row g-3 mb-4">

        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Total Messages</small>
                    <h3 class="mb-0" id="totalMessages">0</h3>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">New</small>
                    <h3 class="mb-0 text-primary" id="newMessages">0</h3>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">In Progress</small>
                    <h3 class="mb-0 text-warning" id="inProgressMessages">0</h3>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Replied</small>
                    <h3 class="mb-0 text-success" id="repliedMessages">0</h3>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Closed</small>
                    <h3 class="mb-0 text-secondary" id="closedMessages">0</h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <div class="row g-3">

                <div class="col-lg-3 col-md-6">
                    <label for="messageSearch" class="form-label">Search</label>
                    <input type="text"
                           id="messageSearch"
                           class="form-control"
                           placeholder="Name, email, phone, subject...">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="messageStatusFilter" class="form-label">Status</label>
                    <select id="messageStatusFilter" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="new">New</option>
                        <option value="in_progress">In Progress</option>
                        <option value="replied">Replied</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="messageSourceFilter" class="form-label">Source</label>
                    <select id="messageSourceFilter" class="form-select">
                        <option value="">All Sources</option>
                        <option value="website">Website</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="facebook">Facebook</option>
                        <option value="instagram">Instagram</option>
                        <option value="google">Google</option>
                        <option value="referral">Referral</option>
                        <option value="phone">Phone</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="messageDateFrom" class="form-label">Date From</label>
                    <input type="date" id="messageDateFrom" class="form-control">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="messageDateTo" class="form-label">Date To</label>
                    <input type="date" id="messageDateTo" class="form-control">
                </div>

                <div class="col-lg-1 col-md-6 d-flex align-items-end">
                    <button type="button"
                            id="resetMessageFilters"
                            class="btn btn-outline-secondary w-100"
                            title="Reset filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- Contact Messages Table --}}
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0">All Messages</h5>

            <select id="messagePerPage" class="form-select form-select-sm" aria-label="Rows per page" style="width: 90px;">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Customer</th>
                            <th>Contact Details</th>
                            <th>Subject</th>
                            <th>Source</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th style="width: 130px;">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="contactMessageTableBody">
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="spinner-border spinner-border-sm text-primary"></div>
                                <span class="ms-2">Loading messages...</span>
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>
        </div>

        <div class="card-footer bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted" id="messagePaginationInfo">
                    Showing 0 messages
                </small>

                <nav>
                    <ul class="pagination pagination-sm mb-0" id="messagePagination"></ul>
                </nav>
            </div>
        </div>

    </div>

</div>

@include('admin.contact-messages.partials.details-modal')

{{-- Notification Toast --}}
<div class="toast-container position-fixed top-0 end-0 p-3">
    <div id="contactMessageToast"
         class="toast align-items-center text-bg-success border-0"
         role="alert"
         aria-live="assertive"
         aria-atomic="true">

        <div class="d-flex">
            <div class="toast-body" id="contactMessageToastMessage">
                Operation completed.
            </div>

            <button type="button"
                    class="btn-close btn-close-white me-2 m-auto"
                    data-bs-dismiss="toast"
                    aria-label="Close"></button>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script src="{{ asset('js/admin/contact-messages.js') }}"></script>
@endpush
