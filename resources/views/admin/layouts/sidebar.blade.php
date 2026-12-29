@php
    $currentUser = auth()->user();
    $isAdmin = $currentUser?->role?->slug === 'admin';
    $currentUser?->loadMissing('role.permissions');
    $permissions = $currentUser?->role?->permissions
        ?->where('is_active', true)
        ->pluck('slug')
        ->flip();
    $can = fn (string $permission) => $isAdmin || $permissions?->has($permission);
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
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
        </a>
    @endif

    <div class="sidebar-section">Property Management</div>
    @if($can('property.view'))
        <a href="{{ route('admin.properties.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
            <i class="bi bi-buildings"></i><span>Properties</span>
        </a>
    @endif
    @if($can('category.view'))
        <a href="{{ route('admin.master-data.categories.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.master-data.categories.*') ? 'active' : '' }}">
            <i class="bi bi-grid"></i><span>Categories</span>
        </a>
    @endif
    @if($can('location.view'))
        <a href="{{ route('admin.master-data.locations.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.master-data.locations.*') ? 'active' : '' }}">
            <i class="bi bi-geo-alt"></i><span>Locations</span>
        </a>
    @endif
    @if($can('amenity.view'))
        <a href="{{ route('admin.master-data.amenities.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.master-data.amenities.*') ? 'active' : '' }}">
            <i class="bi bi-stars"></i><span>Amenities</span>
        </a>
    @endif
    @if($can('lead.view'))
        <a href="{{ route('admin.leads.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.leads.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i><span>Leads</span>
        </a>
    @endif
    @if($can('site_visit.view'))
        <a href="{{ route('admin.site-visits.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.site-visits.*') ? 'active' : '' }}">
            <i class="bi bi-calendar-check"></i><span>Site Visits</span>
        </a>
    @endif
    @if($can('contact_message.view'))
        <a href="{{ route('admin.contact-messages.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}">
            <i class="bi bi-envelope"></i><span>Contact Messages</span>
        </a>
    @endif
    @if($can('owner_submission.view'))
        <a href="{{ route('admin.owner-submissions.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.owner-submissions.*') ? 'active' : '' }}">
            <i class="bi bi-house-add"></i><span>Owner Submissions</span>
        </a>
    @endif
    @if($can('user.manage'))
        <a href="{{ route('admin.agents.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}">
            <i class="bi bi-person-gear"></i><span>Agents & Permissions</span>
        </a>
    @endif

    <div class="sidebar-section">Website Management</div>
    @if($can('blog_category.view'))
        <a href="{{ route('admin.content.blog-categories.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.blog-categories.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i><span>Blog Categories</span>
        </a>
    @endif
    @if($can('blog.view'))
        <a href="{{ route('admin.content.blogs.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.blogs.*') ? 'active' : '' }}">
            <i class="bi bi-journal-text"></i><span>Blogs</span>
        </a>
    @endif
    @if($can('page.view'))
        <a href="{{ route('admin.content.pages.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.pages.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-text"></i><span>Pages</span>
        </a>
    @endif
    @if($can('faq.view'))
        <a href="{{ route('admin.content.faqs.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.faqs.*') ? 'active' : '' }}">
            <i class="bi bi-question-circle"></i><span>FAQs</span>
        </a>
    @endif
    @if($can('testimonial.view'))
        <a href="{{ route('admin.content.testimonials.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.testimonials.*') ? 'active' : '' }}">
            <i class="bi bi-chat-square-quote"></i><span>Testimonials</span>
        </a>
    @endif
    @if($can('social_link.view'))
        <a href="{{ route('admin.content.social-links.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.social-links.*') ? 'active' : '' }}">
            <i class="bi bi-share"></i><span>Social Links</span>
        </a>
    @endif
    @if($can('setting.view'))
        <a href="{{ route('admin.content.settings.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.content.settings.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i><span>Settings</span>
        </a>
    @endif

    <div class="sidebar-section">Reports</div>
    @if($can('property_analytics.view'))
        <a href="{{ route('admin.analytics.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}">
            <i class="bi bi-graph-up"></i><span>Property Analytics</span>
        </a>
    @endif
    @if($can('reports.view'))
        <a href="{{ route('admin.reports.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-bar-graph"></i><span>Reports</span>
        </a>
    @endif
</aside>
