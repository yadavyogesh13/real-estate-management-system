@extends('admin.layouts.app')

@section('title', 'Property Management')

@section('content')

    <div class="container-fluid px-0">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">

            <div>
                <h3 class="mb-1">Property Management</h3>
                <p class="text-muted mb-0">
                    Manage all your property listings.
                </p>
            </div>

            @if(auth()->user()?->hasPermission('property.create') || auth()->user()?->role?->slug === 'admin')
                <button type="button" class="btn btn-primary" id="addPropertyBtn">
                    <i class="bi bi-plus-circle me-1"></i>
                    Add Property
                </button>
            @endif

        </div>


        {{-- Property Statistics --}}
        <div class="row g-3 mb-4">

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Properties</p>
                                <h4 class="mb-0" id="totalProperties">--</h4>
                            </div>
                            <div class="bg-primary bg-opacity-10 rounded p-3">
                                <i class="bi bi-buildings fs-4 text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Published</p>
                                <h4 class="mb-0" id="publishedProperties">--</h4>
                            </div>
                            <div class="bg-success bg-opacity-10 rounded p-3">
                                <i class="bi bi-check-circle fs-4 text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Draft Properties</p>
                                <h4 class="mb-0" id="draftProperties">--</h4>
                            </div>
                            <div class="bg-warning bg-opacity-10 rounded p-3">
                                <i class="bi bi-file-earmark-text fs-4 text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Sold / Rented</p>
                                <h4 class="mb-0" id="closedProperties">--</h4>
                            </div>
                            <div class="bg-info bg-opacity-10 rounded p-3">
                                <i class="bi bi-house-check fs-4 text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>


        {{-- Property Listing Card --}}
        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3">
                <div class="row g-3 align-items-center">

                    {{-- Search --}}
                    <div class="col-lg-4 col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search"></i>
                            </span>

                            <input type="text" class="form-control" id="search"
                                placeholder="Search title, code, location...">
                            <button type="button" class="btn btn-outline-secondary" id="resetFilters">
                                Reset
                            </button>
                        </div>
                    </div>

                    {{-- Listing Type --}}
                    <div class="col-lg-2 col-md-6">
                        <select class="form-select" id="filterListingType">
                            <option value="">All Listing Types</option>
                            <option value="sale">For Sale</option>
                            <option value="rent">For Rent</option>
                            <option value="lease">For Lease</option>
                        </select>
                    </div>

                    {{-- Status --}}
                    <div class="col-lg-2 col-md-6">
                        <select class="form-select" id="filterStatus">
                            <option value="">All Statuses</option>
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="sold">Sold</option>
                            <option value="rented">Rented</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    {{-- Category --}}
                    <div class="col-lg-2 col-md-6">
                        <select class="form-select" id="filterCategory">
                            <option value="">All Categories</option>
                        </select>
                    </div>

                    {{-- Location --}}
                    <div class="col-lg-2 col-md-6">
                        <select class="form-select" id="filterLocation">
                            <option value="">All Locations</option>
                        </select>
                    </div>

                    {{-- Featured Property Filter --}}
                    <div class="col-md-2">
                        <label for="featuredFilter" class="form-label">
                            Featured Status
                        </label>

                        <select id="featuredFilter" class="form-select">
                            <option value="">All Properties</option>
                            <option value="1">Featured</option>
                            <option value="0">Not Featured</option>
                        </select>
                    </div>
                </div>
            </div>


            {{-- Table --}}
            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th style="min-width:70px;">Image</th>
                                <th style="min-width:220px;">Property Details</th>
                                <th style="min-width:130px;">Category</th>
                                <th style="min-width:130px;">Location</th>
                                <th style="min-width:120px;">Price</th>
                                <th style="min-width:110px;">Listing Type</th>
                                <th style="min-width:110px;">Status</th>
                                <th style="min-width:100px;">Featured</th>
                                <th class="text-end" style="min-width:130px;">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="propertiesTableBody">

                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                    </div>

                                    <p class="text-muted mt-2 mb-0">
                                        Loading properties...
                                    </p>
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>


            {{-- Pagination --}}
            <div class="card-footer bg-white">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                    <div class="text-muted small" id="paginationInfo">
                        Showing properties...
                    </div>

                    <nav aria-label="Property pagination">
                        <ul class="pagination pagination-sm mb-0" id="pagination">
                        </ul>
                    </nav>

                </div>

            </div>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- ADD / EDIT PROPERTY MODAL --}}
    {{-- ========================================================= --}}

    <div class="modal fade" id="propertyModal" tabindex="-1" aria-labelledby="propertyModalTitle" aria-hidden="true">

        <div class="modal-dialog modal-xl modal-dialog-scrollable property-modal-dialog">

            <div class="modal-content">

                {{-- Modal Header --}}
                <div class="modal-header">

                    <div>
                        <h5 class="modal-title" id="propertyModalTitle">
                            Add Property
                        </h5>

                        <small class="text-muted">
                            Enter the property information below.
                        </small>
                    </div>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    </button>

                </div>


                {{-- Modal Body --}}
                <div class="modal-body">

                    <form id="propertyForm" enctype="multipart/form-data">
                        @include('admin.properties.partials.form')
                    </form>

                </div>


                {{-- Modal Footer --}}
                <div class="modal-footer bg-light">

                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" form="propertyForm" class="btn btn-primary" id="savePropertyBtn">

                        <span class="save-button-text">
                            <i class="bi bi-check-circle me-1"></i>
                            Save Property
                        </span>

                        <span class="save-button-loading d-none">
                            <span class="spinner-border spinner-border-sm me-1" role="status">
                            </span>
                            Saving...
                        </span>

                    </button>

                </div>

            </div>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- DELETE PROPERTY CONFIRMATION MODAL --}}
    {{-- ========================================================= --}}

    <div class="modal fade" id="deletePropertyModal" tabindex="-1" aria-labelledby="deletePropertyModalLabel"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="deletePropertyModalLabel">
                        Delete Property
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal">
                    </button>
                </div>

                <div class="modal-body">

                    <p class="mb-0">
                        Are you sure you want to delete this property?
                        This action cannot be undone.
                    </p>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-danger" id="confirmDeletePropertyBtn">
                        <i class="bi bi-trash me-1"></i>
                        Delete Property
                    </button>

                </div>

            </div>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- TOAST NOTIFICATION --}}
    {{-- ========================================================= --}}

    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">

        <div id="propertyToast" class="toast align-items-center border-0" role="alert" aria-live="assertive"
            aria-atomic="true">

            <div class="d-flex">

                <div class="toast-body" id="propertyToastMessage">
                    Property operation completed.
                </div>

                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close">
                </button>

            </div>

        </div>

    </div>


@endsection


{{-- ========================================================= --}}
{{-- PAGE CSS --}}
{{-- ========================================================= --}}

@push('styles')

    <style>
        /* Property modal sizing */

        #propertyModal .property-modal-dialog {
            max-width: 95%;
            height: calc(100vh - 30px);
            margin: 15px auto;
        }

        #propertyModal .modal-content {
            height: 100%;
            max-height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #propertyModal .modal-header {
            flex-shrink: 0;
            background: #fff;
            z-index: 2;
        }

        #propertyModal .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 24px;
        }

        #propertyModal .modal-footer {
            flex-shrink: 0;
            background: #fff;
            z-index: 2;
        }

        /* Modal scrollbar */

        #propertyModal .modal-body::-webkit-scrollbar {
            width: 7px;
        }

        #propertyModal .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        #propertyModal .modal-body::-webkit-scrollbar-thumb {
            background: #bdbdbd;
            border-radius: 10px;
        }

        /* Table */

        #propertiesTableBody td {
            vertical-align: middle;
        }

        .property-thumbnail {
            width: 60px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
        }

        .property-placeholder {
            width: 60px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f3f5;
            border-radius: 6px;
        }

        /* Responsive modal */

        @media (max-width: 767px) {

            #propertyModal .property-modal-dialog {
                max-width: 100%;
                height: 100%;
                margin: 0;
            }

            #propertyModal .modal-content {
                border-radius: 0;
            }

            #propertyModal .modal-body {
                padding: 15px;
            }

        }
    </style>

@endpush

@include('admin.properties.partials.image-gallery')
@include('admin.properties.partials.document-manager')
@include('admin.properties.partials.status-history')
@include('admin.properties.partials.enquiries')

{{-- ========================================================= --}}
{{-- PAGE JAVASCRIPT --}}
{{-- ========================================================= --}}

@push('scripts')
    <script src="{{ asset('js/admin-api.js') }}"></script>
    <script src="{{ asset('js/admin/properties.js') }}"></script>
    <script src="{{ asset('js/admin/property-images.js') }}"></script>
    <script src="{{ asset('js/admin/property-documents.js') }}"></script>
    <script src="{{ asset('js/admin/property-status-history.js') }}"></script>
    <script src="{{ asset('js/admin/property-enquiries.js') }}"></script>
@endpush