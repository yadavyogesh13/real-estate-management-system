<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyOwnerSubmission;
use App\Models\PropertyView;
use App\Models\SiteVisit;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_properties' => Property::count(),

            'published_properties' => Property::where(
                'status',
                'published'
            )->count(),

            'total_leads' => Lead::count(),

            'new_leads' => Lead::where('status', 'new')->count(),

            'total_site_visits' => SiteVisit::count(),

            'upcoming_visits' => SiteVisit::where('status', 'scheduled')
                ->where('scheduled_at', '>=', now())
                ->count(),

            'new_messages' => ContactMessage::where(
                'status',
                'new'
            )->count(),

            'pending_owner_submissions' => PropertyOwnerSubmission::where(
                'status',
                'pending'
            )->count(),

            'total_views' => PropertyView::where(
                'viewed_at',
                '>=',
                now()->subDays(29)->startOfDay()
            )->count(),

            'total_blogs' => Blog::count(),

            'total_users' => User::count(),
        ];

        $recentLeads = Lead::query()
            ->latest()
            ->limit(5)
            ->get();

        $upcomingVisits = SiteVisit::query()
            ->with(['lead', 'property'])
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();

        $recentProperties = Property::query()
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', compact(
            'stats',
            'recentLeads',
            'upcomingVisits',
            'recentProperties'
        ));
    }
}