
@extends('admin.layouts.app')

@section('title', 'Location Management')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Location Management</h4>
            <p class="text-muted mb-0">
                Manage states, cities, areas and property locations.
            </p>
        </div>

        @if(auth()->user()?->hasPermission('location.create') || auth()->user()?->role?->slug === 'admin')
            <button class="btn btn-primary" id="addLocationBtn">
                <i class="bi bi-plus-lg"></i> Add Location
            </button>
        @endif
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input
                        type="text"
                        id="locationSearch"
                        class="form-control"
                        placeholder="Search location..."
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Location Type</label>
                    <select id="locationTypeFilter" class="form-select">
                        <option value="">All Types</option>
                        <option value="country">Country</option>
                        <option value="state">State</option>
                        <option value="city">City</option>
                        <option value="area">Area</option>
                        <option value="locality">Locality</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select id="locationStatusFilter" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="locationPerPage">Rows per page</label>
                    <select id="locationPerPage" class="form-select">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

            </div>
        </div>
    </div>

    {{-- Location Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Location</th>
                            <th>Parent Location</th>
                            <th>Type</th>
                            <th>Slug</th>
                            <th>Pincode</th>
                            <th>Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="locationTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                Loading locations...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <small class="text-muted" id="locationPaginationInfo"></small>
                <nav aria-label="Location pagination">
                    <ul class="pagination pagination-sm mb-0" id="locationPagination"></ul>
                </nav>
            </div>

        </div>
    </div>

</div>

{{-- Add/Edit Location Modal --}}
<div class="modal fade" id="locationModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <form id="locationForm">

                <div class="modal-header">
                    <h5 class="modal-title" id="locationModalLabel">
                        Add Location
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" id="locationId">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">
                                Location Name <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationName"
                                name="name"
                                required
                            >

                            <div class="invalid-feedback" id="locationNameError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Slug <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationSlug"
                                name="slug"
                                required
                            >

                            <div class="invalid-feedback" id="locationSlugError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Location Type <span class="text-danger">*</span>
                            </label>

                            <select
                                class="form-select"
                                id="locationType"
                                name="location_type"
                                required
                            >
                                <option value="">Select Type</option>
                                <option value="country">Country</option>
                                <option value="state">State</option>
                                <option value="city">City</option>
                                <option value="area">Area</option>
                                <option value="locality">Locality</option>
                            </select>

                            <div class="invalid-feedback" id="locationTypeError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Parent Location</label>

                            <select
                                class="form-select"
                                id="locationParent"
                                name="parent_id"
                            >
                                <option value="">No Parent Location</option>
                            </select>

                            <div class="invalid-feedback" id="locationParentError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Pincode</label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationPincode"
                                name="pincode"
                            >

                            <div class="invalid-feedback" id="locationPincodeError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Location Code</label>

                            <input
                                type="text"
                                class="form-control"
                                id="locationCode"
                                name="code"
                            >

                            <div class="invalid-feedback" id="locationCodeError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Sort Order</label>

                            <input
                                type="number"
                                class="form-control"
                                id="locationSortOrder"
                                name="sort_order"
                                min="0"
                                value="0"
                            >

                            <div class="invalid-feedback" id="locationSortOrderError"></div>
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check mt-3">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="locationIsActive"
                                    checked
                                >

                                <label class="form-check-label" for="locationIsActive">
                                    Active
                                </label>
                            </div>
                        </div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                        id="saveLocationBtn"
                    >
                        Save Location
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

{{-- Toast --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="locationToast"
         class="toast"
         role="alert"
         aria-live="assertive"
         aria-atomic="true">

        <div class="toast-header">
            <strong class="me-auto">Notification</strong>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="toast"></button>
        </div>

        <div class="toast-body" id="locationToastMessage"></div>
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script>
    window.LOCATION_ROUTES = {
        data: @json(route('admin.master-data.locations.data')),
        options: @json(route('admin.master-data.locations.options')),
        store: @json(route('admin.master-data.locations.store')),
        show: @json(url('/admin/master-data/locations')),
        update: @json(url('/admin/master-data/locations')),
        status: @json(url('/admin/master-data/locations'))
    };
</script>

<script src="{{ asset('js/admin/master-data/locations.js') }}"></script>
@endpush
