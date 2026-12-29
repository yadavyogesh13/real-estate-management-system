@extends('admin.layouts.app')

@section('title', $configuration['title'])
@section('page-heading', $configuration['title'])

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">{{ $configuration['title'] }}</h1>
            <p class="text-muted mb-0">
                @if($configuration['module'] === 'settings')
                    Update the website settings used by the existing public website.
                @else
                    Manage website content and its publishing status.
                @endif
            </p>
        </div>
        @if($configuration['module'] !== 'settings' && $configuration['permissions']['create'])
            <button class="btn btn-primary" id="addRecordButton" type="button">
                <i class="bi bi-plus-lg me-1"></i> Add {{ rtrim($configuration['title'], 's') }}
            </button>
        @endif
    </div>

    @if($configuration['module'] === 'settings')
        <form id="settingsForm">
            <div id="settingsContainer">
                <div class="content-card p-4 text-center text-muted">
                    <span class="spinner-border spinner-border-sm me-2" role="status"></span>
                    Loading settings...
                </div>
            </div>
            @if($configuration['permissions']['update'])
                <div class="d-flex justify-content-end mt-3">
                    <button class="btn btn-primary" type="submit" id="saveSettingsButton">
                        Save Settings
                    </button>
                </div>
            @endif
        </form>
    @else
        <div class="content-card p-3 p-lg-4">
            <div class="row g-3 align-items-end mb-3">
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="recordSearch">Search</label>
                    <input class="form-control" id="recordSearch" type="search" placeholder="Search {{ strtolower($configuration['title']) }}..." autocomplete="off">
                </div>
                <div class="col-md-3 col-xl-2">
                    <label class="form-label" for="recordPerPage">Rows per page</label>
                    <select class="form-select" id="recordPerPage">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-3 col-xl-2" id="recordStatusFilterWrap">
                    <label class="form-label" for="recordStatusFilter">Status</label>
                    <select class="form-select" id="recordStatusFilter">
                        <option value="">All</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light" id="recordTableHead"></thead>
                    <tbody id="recordTableBody">
                        <tr><td class="text-center py-5 text-muted">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                <small class="text-muted" id="recordPaginationInfo"></small>
                <nav aria-label="Content list pagination">
                    <ul class="pagination pagination-sm mb-0" id="recordPagination"></ul>
                </nav>
            </div>
        </div>
    @endif
</div>

<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast" id="managementToast" role="status" aria-live="polite" aria-atomic="true">
        <div class="toast-header">
            <strong class="me-auto">Admin</strong>
            <button class="btn-close" type="button" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="managementToastMessage"></div>
    </div>
</div>

<div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="recordForm">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="recordModalTitle">Add record</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="recordFormError" role="alert"></div>
                    <div class="row g-3" id="recordFields"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit" id="saveRecordButton">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script>
    window.ADMIN_MANAGEMENT = @json($configuration);
</script>
<script src="{{ asset('js/admin/management.js') }}"></script>
@endpush
