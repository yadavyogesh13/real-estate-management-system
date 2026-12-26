@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard Overview')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Welcome back, {{ auth()->user()->name }}!</h4>
        <p class="text-muted mb-0">
            Here's what's happening with your real estate business.
        </p>
    </div>

    {{-- Statistics Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Properties</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['total_properties']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-buildings"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Published Properties</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['published_properties']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-house-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Leads</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['total_leads']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">New Leads</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['new_leads']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-person-plus"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Site Visits</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['total_site_visits']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Upcoming Visits</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['upcoming_visits']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Property Views (30 days)</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['total_views']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="bi bi-eye"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">New Messages</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['new_messages']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-danger-subtle text-danger">
                        <i class="bi bi-envelope"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Pending Owner Submissions</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['pending_owner_submissions']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-house-add"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Blogs</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['total_blogs']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-journal-text"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Users</p>
                        <h3 class="fw-bold mb-0">
                            {{ number_format($stats['total_users']) }}
                        </h3>
                    </div>
                    <div class="stat-icon bg-secondary-subtle text-secondary">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Recent Leads and Upcoming Visits --}}
    <div class="row g-3 mb-4">

        <div class="col-12 col-xl-6">
            <div class="card content-card h-100">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Recent Leads</h6>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($recentLeads as $lead)
                                <tr>
                                    <td>{{ $lead->name }}</td>
                                    <td>{{ $lead->phone }}</td>
                                    <td>
                                        <span class="badge text-bg-secondary">
                                            {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                                        </span>
                                    </td>
                                    <td>{{ $lead->created_at?->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        No leads found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card content-card h-100">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Upcoming Site Visits</h6>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Property</th>
                                <th>Scheduled At</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($upcomingVisits as $visit)
                                <tr>
                                    <td>{{ $visit->lead?->name ?? 'N/A' }}</td>
                                    <td>{{ $visit->property?->title ?? 'N/A' }}</td>
                                    <td>
                                        {{ $visit->scheduled_at?->format('d M Y, h:i A') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        No upcoming visits.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>

    {{-- Recent Properties --}}
    <div class="card content-card">

        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Recently Added Properties</h6>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Property Code</th>
                        <th>Property Name</th>
                        <th>Listing Type</th>
                        <th>Price</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($recentProperties as $property)
                        <tr>
                            <td>{{ $property->property_code }}</td>
                            <td>{{ $property->title }}</td>
                            <td>{{ ucfirst($property->listing_type) }}</td>
                            <td>₹{{ number_format((float) $property->price) }}</td>
                            <td>
                                <span class="badge text-bg-secondary">
                                    {{ ucfirst(str_replace('_', ' ', $property->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                No properties found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

    </div>

@endsection