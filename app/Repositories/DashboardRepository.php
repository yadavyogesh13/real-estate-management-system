<?php

namespace App\Repositories;

use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyOwnerSubmission;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardRepository
{
    public function propertyStats(): array
    {
        return [
            'total' => Property::count(),

            'published' => Property::where('status', 'published')->count(),

            'draft' => Property::where('status', 'draft')->count(),

            'sold' => Property::where('status', 'sold')->count(),

            'rented' => Property::where('status', 'rented')->count(),

            'inactive' => Property::where('status', 'inactive')->count(),

            'featured' => Property::where('is_featured', true)->count(),

            'for_sale' => Property::where('listing_type', 'sale')
                ->where('status', 'published')
                ->count(),

            'for_rent' => Property::where('listing_type', 'rent')
                ->where('status', 'published')
                ->count(),

            'for_lease' => Property::where('listing_type', 'lease')
                ->where('status', 'published')
                ->count(),
        ];
    }

    public function leadStats(): array
    {
        $statuses = [
            'new',
            'contacted',
            'qualified',
            'visit_scheduled',
            'negotiation',
            'converted',
            'lost',
        ];

        $statusCounts = Lead::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];

        foreach ($statuses as $status) {
            $result[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        return [
            'total' => Lead::count(),

            'by_status' => $result,

            'open' => Lead::open()->count(),

            'unassigned' => Lead::whereNull('assigned_to')
                ->whereNotIn('status', ['converted', 'lost'])
                ->count(),

            'follow_ups_due' => Lead::followUpDue()->count(),

            'follow_ups_upcoming' => Lead::whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '>', now())
                ->whereNotIn('status', ['converted', 'lost'])
                ->count(),
        ];
    }

    public function siteVisitStats(): array
    {
        $statuses = [
            'scheduled',
            'confirmed',
            'completed',
            'cancelled',
            'rescheduled',
            'no_show',
        ];

        $statusCounts = SiteVisit::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];

        foreach ($statuses as $status) {
            $result[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        return [
            'total' => SiteVisit::count(),

            'by_status' => $result,

            'upcoming' => SiteVisit::whereIn('status', [
                'scheduled',
                'confirmed',
                'rescheduled',
            ])->where('scheduled_at', '>=', now())->count(),

            'today' => SiteVisit::whereDate('scheduled_at', today())
                ->whereIn('status', ['scheduled', 'confirmed', 'rescheduled'])
                ->count(),

            'completed' => SiteVisit::where('status', 'completed')->count(),

            'no_show' => SiteVisit::where('status', 'no_show')->count(),
        ];
    }

    public function enquiryStats(): array
    {
        return [
            'contact_messages' => [
                'total' => ContactMessage::count(),

                'new' => ContactMessage::where('status', 'new')->count(),

                'in_progress' => ContactMessage::where('status', 'in_progress')->count(),

                'replied' => ContactMessage::where('status', 'replied')->count(),

                'closed' => ContactMessage::where('status', 'closed')->count(),
            ],

            'owner_submissions' => [
                'total' => PropertyOwnerSubmission::count(),

                'pending' => PropertyOwnerSubmission::where('status', 'pending')->count(),

                'under_review' => PropertyOwnerSubmission::where('status', 'under_review')->count(),

                'approved' => PropertyOwnerSubmission::where('status', 'approved')->count(),

                'rejected' => PropertyOwnerSubmission::where('status', 'rejected')->count(),

                'converted' => PropertyOwnerSubmission::where('status', 'converted')->count(),
            ],
        ];
    }

    public function agentPerformance(): array
    {
        $agents = User::query()
            ->where('status', 'active')
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        $leadCounts = Lead::query()
            ->select(
                'assigned_to',
                DB::raw('COUNT(*) as total_leads'),
                DB::raw("SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted_leads"),
                DB::raw("SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost_leads")
            )
            ->whereNotNull('assigned_to')
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        $visitCounts = SiteVisit::query()
            ->select(
                'assigned_to',
                DB::raw('COUNT(*) as total_visits'),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_visits")
            )
            ->whereNotNull('assigned_to')
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        $contactCounts = ContactMessage::query()
            ->select(
                'assigned_to',
                DB::raw('COUNT(*) as total_messages'),
                DB::raw("SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_messages")
            )
            ->whereNotNull('assigned_to')
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        return $agents->map(function ($agent) use (
            $leadCounts,
            $visitCounts,
            $contactCounts
        ) {
            $leads = $leadCounts->get($agent->id);
            $visits = $visitCounts->get($agent->id);
            $messages = $contactCounts->get($agent->id);

            $totalLeads = (int) ($leads->total_leads ?? 0);
            $convertedLeads = (int) ($leads->converted_leads ?? 0);

            return [
                'user_id' => $agent->id,
                'name' => $agent->name,
                'email' => $agent->email,

                'leads' => [
                    'total' => $totalLeads,
                    'converted' => $convertedLeads,
                    'lost' => (int) ($leads->lost_leads ?? 0),
                    'conversion_rate' => $totalLeads > 0
                        ? round(($convertedLeads / $totalLeads) * 100, 2)
                        : 0,
                ],

                'site_visits' => [
                    'total' => (int) ($visits->total_visits ?? 0),
                    'completed' => (int) ($visits->completed_visits ?? 0),
                ],

                'contact_messages' => [
                    'total' => (int) ($messages->total_messages ?? 0),
                    'closed' => (int) ($messages->closed_messages ?? 0),
                ],
            ];
        })->values()->all();
    }

    public function dailyCounts(
        string $table,
        string $dateColumn,
        string $dateFrom,
        string $dateTo,
        array $conditions = []
    ): array {
        // Table and column names are selected internally, never from user input.
        $allowed = [
            'leads' => ['created_at'],
            'properties' => ['created_at'],
            'site_visits' => ['scheduled_at'],
        ];

        if (!isset($allowed[$table]) ||
            !in_array($dateColumn, $allowed[$table], true)) {
            throw new \InvalidArgumentException('Invalid report source.');
        }

        $query = DB::table($table)
            ->selectRaw("DATE($dateColumn) as report_date, COUNT(*) as total")
            ->whereDate($dateColumn, '>=', $dateFrom)
            ->whereDate($dateColumn, '<=', $dateTo);

        if ($table === 'properties') {
            $query->whereNull('deleted_at');
        }

        foreach ($conditions as $column => $value) {
            $query->where($column, $value);
        }

        return $query->groupByRaw("DATE($dateColumn)")
            ->orderBy('report_date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->report_date,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    public function leadConversionReport(
        string $dateFrom,
        string $dateTo
    ): array {
        return Lead::query()
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->select(
                DB::raw('DATE(created_at) as report_date'),
                DB::raw('COUNT(*) as total_leads'),
                DB::raw("SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted_leads"),
                DB::raw("SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost_leads")
            )
            ->groupByRaw('DATE(created_at)')
            ->orderBy('report_date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->report_date,
                'total_leads' => (int) $row->total_leads,
                'converted_leads' => (int) $row->converted_leads,
                'lost_leads' => (int) $row->lost_leads,
            ])
            ->all();
    }

    public function propertyListingReport(
        string $dateFrom,
        string $dateTo
    ): array {
        return Property::query()
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->select(
                DB::raw('DATE(created_at) as report_date'),
                DB::raw('COUNT(*) as total_properties'),
                DB::raw("SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published"),
                DB::raw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft"),
                DB::raw("SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) as sold"),
                DB::raw("SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as rented")
            )
            ->groupByRaw('DATE(created_at)')
            ->orderBy('report_date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->report_date,
                'total_properties' => (int) $row->total_properties,
                'published' => (int) $row->published,
                'draft' => (int) $row->draft,
                'sold' => (int) $row->sold,
                'rented' => (int) $row->rented,
            ])
            ->all();
    }

    public function siteVisitReport(
        string $dateFrom,
        string $dateTo
    ): array {
        return SiteVisit::query()
            ->whereDate('scheduled_at', '>=', $dateFrom)
            ->whereDate('scheduled_at', '<=', $dateTo)
            ->select(
                DB::raw('DATE(scheduled_at) as report_date'),
                DB::raw('COUNT(*) as total_visits'),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed"),
                DB::raw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled"),
                DB::raw("SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) as no_show")
            )
            ->groupByRaw('DATE(scheduled_at)')
            ->orderBy('report_date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->report_date,
                'total_visits' => (int) $row->total_visits,
                'completed' => (int) $row->completed,
                'cancelled' => (int) $row->cancelled,
                'no_show' => (int) $row->no_show,
            ])
            ->all();
    }
}