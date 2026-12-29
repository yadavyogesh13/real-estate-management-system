@php
    $currentUser = auth()->user();

    $isAdmin = $currentUser?->role?->slug === 'admin';

    $can = fn(string $permission) =>
        $isAdmin || $currentUser?->hasPermission($permission);
@endphp

<aside class="admin-sidebar" id="adminSidebar">

    <div class="sidebar-brand">
        <i class="bi bi-buildings me-2"></i>
        Real Estate Admin
    </div>

    <div class="sidebar-section">Main</div>

    @if($can('dashboard.view'))
        <a href="{{ route('admin.dashboard') }}"
            class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>
    @endif

    <div class="sidebar-section">Property Management</div>

    @if($can('property.view'))
        <a href="{{ route('admin.properties.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
            <i class="bi bi-buildings"></i>
            Properties
        </a>
    @endif

    @if($can('category.view'))
        <a href="#" class="sidebar-link">
            <i class="bi bi-grid"></i> Categories
        </a>
    @endif

    @if($can('location.view'))
        <a href="#" class="sidebar-link">
            <i class="bi bi-geo-alt"></i> Locations
        </a>
    @endif

    @if($can('amenity.view'))
        <a href="#" class="sidebar-link">
            <i class="bi bi-stars"></i> Amenities
        </a>
    @endif

    @if($can('lead.view'))
        <a href="{{ route('admin.leads.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.leads.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            Leads
        </a>
    @endif
   
    @if($can('site_visit.view'))
        <a href="{{ route('admin.site-visits.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.site-visits.*') ? 'active' : '' }}">

            <i class="bi bi-calendar-check"></i>
            Site Visits
        </a>
    @endif

    <a href="#" class="sidebar-link">
        <i class="bi bi-envelope"></i> Contact Messages
    </a>

    <a href="#" class="sidebar-link">
        <i class="bi bi-house-add"></i> Owner Submissions
    </a>

    <div class="sidebar-section">Website Management</div>

    <a href="#" class="sidebar-link">
        <i class="bi bi-journal-text"></i> Blogs
    </a>

    <a href="#" class="sidebar-link">
        <i class="bi bi-file-earmark-text"></i> Pages
    </a>

    <a href="#" class="sidebar-link">
        <i class="bi bi-question-circle"></i> FAQs
    </a>

    <a href="#" class="sidebar-link">
        <i class="bi bi-chat-square-quote"></i> Testimonials
    </a>

    <a href="#" class="sidebar-link">
        <i class="bi bi-gear"></i> Settings
    </a>

    <div class="sidebar-section">Reports</div>

    <a href="#" class="sidebar-link">
        <i class="bi bi-graph-up"></i> Analytics
    </a>

</aside>