@extends('admin.layouts.app')

@section('title', 'Reports')
@section('page-heading', 'Reports')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h1 class="h4 mb-1">Reports</h1>
        <p class="text-muted mb-0">View existing lead, property, and site visit reports.</p>
    </div>
    <div class="content-card p-3 p-lg-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="reportType" class="form-label">Report</label>
                <select id="reportType" class="form-select">
                    <option value="leads">Leads</option>
                    <option value="properties">Properties</option>
                    <option value="site-visits">Site visits</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="reportDateFrom" class="form-label">From</label>
                <input class="form-control" type="date" id="reportDateFrom">
            </div>
            <div class="col-md-3">
                <label for="reportDateTo" class="form-label">To</label>
                <input class="form-control" type="date" id="reportDateTo">
            </div>
            <div class="col-md-2">
                <label for="reportGroupBy" class="form-label">Group by</label>
                <select id="reportGroupBy" class="form-select">
                    <option value="day">Day</option><option value="week">Week</option><option value="month" selected>Month</option>
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" id="loadReport" type="button" aria-label="Load report"><i class="bi bi-search"></i></button>
            </div>
        </div>
    </div>
    <div class="mt-3" id="reportResult">
        <div class="content-card p-4 text-center text-muted">Choose a report to load.</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-api.js') }}"></script>
<script src="{{ asset('js/admin/reports.js') }}"></script>
@endpush
