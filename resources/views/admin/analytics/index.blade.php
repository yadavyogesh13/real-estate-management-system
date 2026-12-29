@extends('admin.layouts.app')

@section('title', 'Property Analytics')
@section('page-heading', 'Property Analytics')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Property Analytics</h1>
            <p class="text-muted mb-0">Review property views and the properties receiving the most attention.</p>
        </div>
        <div class="d-flex flex-wrap align-items-end gap-2">
            <div><label class="form-label mb-1" for="analyticsFrom">From</label><input class="form-control" type="date" id="analyticsFrom"></div>
            <div><label class="form-label mb-1" for="analyticsTo">To</label><input class="form-control" type="date" id="analyticsTo"></div>
            <button class="btn btn-primary" id="refreshAnalytics" type="button"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
        </div>
    </div>

    <div class="row g-3 mb-3" id="analyticsSummary">
        <div class="col-12"><div class="content-card p-4 text-center text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading analytics...</div></div>
    </div>
    <div class="row g-3">
        <div class="col-xl-7">
            <section class="content-card p-3 p-lg-4 h-100">
                <h2 class="h6 mb-3">Daily property views</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Date</th><th class="text-end">Views</th></tr></thead>
                        <tbody id="dailyViewsBody"><tr><td colspan="2" class="text-center text-muted py-4">Loading...</td></tr></tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="content-card p-3 p-lg-4 h-100">
                <h2 class="h6 mb-3">Top properties</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Property</th><th class="text-end">Views</th><th></th></tr></thead>
                        <tbody id="topPropertiesBody"><tr><td colspan="3" class="text-center text-muted py-4">Loading...</td></tr></tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<div class="modal fade" id="analyticsPropertyModal" tabindex="-1" aria-labelledby="analyticsPropertyModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="analyticsPropertyModalTitle">Property views</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="analyticsPropertyDetails"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script src="{{ asset('js/admin/analytics.js') }}"></script>
@endpush
