@extends('admin.layouts.app')

@section('title', 'Owner Submissions')
@section('page-heading', 'Owner Submissions')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h1 class="h4 mb-1">Owner Submissions</h1>
        <p class="text-muted mb-0">Review property listings sent by owners.</p>
    </div>

    <div class="content-card p-3 p-lg-4">
        <div class="row g-3 align-items-end mb-3">
            <div class="col-lg-5">
                <label for="submissionSearch" class="form-label">Search</label>
                <input id="submissionSearch" class="form-control" type="search" placeholder="Owner name, contact, or property..." autocomplete="off">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="submissionStatus" class="form-label">Status</label>
                <select id="submissionStatus" class="form-select">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="under_review">Under review</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="converted">Converted</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="submissionListingType" class="form-label">Listing type</label>
                <select id="submissionListingType" class="form-select">
                    <option value="">All types</option><option value="sale">Sale</option><option value="rent">Rent</option><option value="lease">Lease</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="submissionDateFrom" class="form-label">Received from</label>
                <input id="submissionDateFrom" class="form-control" type="date">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="submissionDateTo" class="form-label">Received to</label>
                <input id="submissionDateTo" class="form-control" type="date">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="submissionPerPage" class="form-label">Rows per page</label>
                <select id="submissionPerPage" class="form-select">
                    <option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>Property</th><th>Owner</th><th>Category / Location</th><th>Listing</th><th>Expected price</th><th>Reviewer</th><th>Status</th><th>Received</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody id="submissionTableBody">
                    <tr><td colspan="9" class="text-center py-5 text-muted">Loading submissions...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted" id="submissionPaginationInfo"></small>
            <ul class="pagination pagination-sm mb-0" id="submissionPagination"></ul>
        </div>
    </div>
</div>

<div class="modal fade" id="submissionModal" tabindex="-1" aria-labelledby="submissionModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="submissionModalTitle">Submission details</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="submissionError" role="alert"></div>
                <div id="submissionDetails"></div>
                <div class="border-top mt-3 pt-3 d-none" id="submissionAssignWrap">
                    <label class="form-label" for="submissionReviewer">Assign reviewer</label>
                    <div class="input-group">
                        <select class="form-select" id="submissionReviewer">
                            <option value="">Select reviewer</option>
                            @foreach($reviewers as $reviewer)
                                <option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline-primary" type="button" id="assignSubmissionButton">Assign</button>
                    </div>
                </div>
                <div class="border-top mt-3 pt-3 d-none" id="submissionRejectWrap">
                    <label class="form-label" for="submissionRejectionReason">Rejection reason</label>
                    <textarea class="form-control mb-2" id="submissionRejectionReason" rows="2" maxlength="1000"></textarea>
                    <label class="form-label" for="submissionAdminNotes">Internal note (optional)</label>
                    <textarea class="form-control" id="submissionAdminNotes" rows="2" maxlength="5000"></textarea>
                </div>
            </div>
            <div class="modal-footer flex-wrap">
                <button class="btn btn-light me-auto" type="button" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-outline-danger d-none" type="button" id="rejectSubmissionButton">Reject</button>
                <button class="btn btn-success d-none" type="button" id="approveSubmissionButton">Approve</button>
                <button class="btn btn-primary d-none" type="button" id="convertSubmissionButton">Convert to property</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast" id="submissionToast" role="status" aria-live="polite" aria-atomic="true">
        <div class="toast-body" id="submissionToastMessage"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script>
    window.OWNER_SUBMISSIONS_CONFIG = {
        permissions: @json($permissions),
        reviewers: @json($reviewers->map(fn ($reviewer) => ['id' => $reviewer->id, 'name' => $reviewer->name])->values())
    };
</script>
<script src="{{ asset('js/admin/owner-submissions.js') }}"></script>
@endpush
