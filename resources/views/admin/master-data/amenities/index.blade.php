@extends('admin.layouts.app')

@section('title', 'Amenity Management')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Amenity Management</h4>
            <p class="text-muted mb-0">
                Manage amenities available for property listings.
            </p>
        </div>

        @if(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('amenity.create'))
            <button type="button" class="btn btn-primary" id="addAmenityBtn">
                <i class="bi bi-plus-lg"></i> Add Amenity
            </button>
        @endif
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text"
                           class="form-control"
                           id="amenitySearch"
                           placeholder="Search amenity name or slug">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Group</label>
                    <select class="form-select" id="amenityGroupFilter">
                        <option value="">All Groups</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="amenityStatusFilter">
                        <option value="">All Statuses</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="amenityPerPage">Rows per page</label>
                    <select class="form-select" id="amenityPerPage">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="60">#</th>
                            <th>Amenity</th>
                            <th>Slug</th>
                            <th>Group</th>
                            <th>Icon</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="amenityTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                Loading amenities...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <small class="text-muted" id="amenityPaginationInfo"></small>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="amenityPagination"></ul>
                </nav>
            </div>

        </div>
    </div>

</div>


{{-- Add/Edit Modal --}}
<div class="modal fade" id="amenityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <form id="amenityForm">

                <div class="modal-header">
                    <h5 class="modal-title" id="amenityModalLabel">
                        Add Amenity
                    </h5>
                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" id="amenityId">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">
                                Amenity Name <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="amenityName"
                                   maxlength="150"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Slug <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="amenitySlug"
                                   maxlength="180"
                                   required>
                            <small class="text-muted">
                                URL-friendly unique identifier.
                            </small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Group</label>
                            <input type="text"
                                   class="form-control"
                                   id="amenityGroup"
                                   maxlength="100"
                                   list="amenityGroupSuggestions"
                                   placeholder="Example: Facilities">
                            <datalist id="amenityGroupSuggestions"></datalist>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Icon</label>
                            <input type="text"
                                   class="form-control"
                                   id="amenityIcon"
                                   maxlength="100"
                                   placeholder="Example: bi bi-car-front">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Sort Order</label>
                            <input type="number"
                                   class="form-control"
                                   id="amenitySortOrder"
                                   min="0"
                                   value="0">
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check mt-4">
                                <input type="checkbox"
                                       class="form-check-input"
                                       id="amenityIsActive"
                                       checked>
                                <label class="form-check-label" for="amenityIsActive">
                                    Active
                                </label>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control"
                                      id="amenityDescription"
                                      rows="3"
                                      placeholder="Enter amenity description"></textarea>
                        </div>

                    </div>

                    <div class="alert alert-danger d-none mt-3"
                         id="amenityFormError"></div>

                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit"
                            class="btn btn-primary"
                            id="saveAmenityBtn">
                        Save Amenity
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


{{-- Toast --}}
<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast" id="amenityToast" role="alert">
        <div class="toast-header">
            <strong class="me-auto">Notification</strong>
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" id="amenityToastMessage"></div>
    </div>
</div>
@endsection


@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script src="{{ asset('js/admin/master-data/amenities.js') }}"></script>
@endpush