
@extends('admin.layouts.app')

@section('title', 'Category Management')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Property Categories</h4>
            <p class="text-muted mb-0">
                Manage property categories and subcategories.
            </p>
        </div>

        @if(auth()->user()?->hasPermission('category.create') || auth()->user()?->role?->slug === 'admin')
            <button class="btn btn-primary" id="addCategoryBtn">
                <i class="bi bi-plus-lg"></i> Add Category
            </button>
        @endif
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input
                        type="text"
                        id="categorySearch"
                        class="form-control"
                        placeholder="Search category..."
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select id="categoryStatusFilter" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="categoryPerPage">Rows per page</label>
                    <select id="categoryPerPage" class="form-select">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

            </div>
        </div>
    </div>

    {{-- Category Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Category</th>
                            <th>Parent Category</th>
                            <th>Slug</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="categoryTableBody">
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                Loading categories...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <small class="text-muted" id="categoryPaginationInfo"></small>
                <nav aria-label="Category pagination">
                    <ul class="pagination pagination-sm mb-0" id="categoryPagination"></ul>
                </nav>
            </div>

        </div>
    </div>

</div>

{{-- Add/Edit Category Modal --}}
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <form id="categoryForm">

                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalLabel">
                        Add Category
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" id="categoryId">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">
                                Category Name <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="categoryName"
                                name="name"
                                required
                            >

                            <div class="invalid-feedback" id="categoryNameError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Slug <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="categorySlug"
                                name="slug"
                                required
                            >

                            <div class="invalid-feedback" id="categorySlugError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Parent Category</label>

                            <select
                                class="form-select"
                                id="categoryParent"
                                name="parent_id"
                            >
                                <option value="">Main Category</option>
                            </select>

                            <div class="invalid-feedback" id="categoryParentError"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Sort Order</label>

                            <input
                                type="number"
                                class="form-control"
                                id="categorySortOrder"
                                name="sort_order"
                                min="0"
                                value="0"
                            >

                            <div class="invalid-feedback" id="categorySortOrderError"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Description</label>

                            <textarea
                                class="form-control"
                                id="categoryDescription"
                                name="description"
                                rows="3"
                            ></textarea>

                            <div class="invalid-feedback" id="categoryDescriptionError"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="categoryIsActive"
                                    checked
                                >

                                <label class="form-check-label" for="categoryIsActive">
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
                        id="saveCategoryBtn"
                    >
                        Save Category
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

{{-- Toast --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="categoryToast"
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

        <div class="toast-body" id="categoryToastMessage"></div>
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script>
    window.CATEGORY_ROUTES = {
        data: @json(route('admin.master-data.categories.data')),
        options: @json(route('admin.master-data.categories.options')),
        store: @json(route('admin.master-data.categories.store')),
        show: @json(url('/admin/master-data/categories')),
        update: @json(url('/admin/master-data/categories')),
        status: @json(url('/admin/master-data/categories'))
    };
</script>

<script src="{{ asset('js/admin/master-data/categories.js') }}"></script>
@endpush
