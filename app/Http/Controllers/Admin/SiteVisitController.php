<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use App\Models\SiteVisit;
use App\Services\SiteVisitService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class SiteVisitController extends Controller
{
    /**
     * Display the Site Visit Management page.
     */
    public function index()
    {
        return view('admin.site-visits.index');
    }

    /**
     * Fetch site visits using AJAX.
     */
    public function data(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],

            'status' => [
                'nullable',
                Rule::in([
                    'scheduled',
                    'confirmed',
                    'rescheduled',
                    'completed',
                    'cancelled',
                    'no_show',
                ]),
            ],

            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],

            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = SiteVisit::query()
            ->with([
                'lead',
                'property',
                'assignedUser',
            ]);

        // Search customer and property details.
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {

                $q->whereHas('lead', function ($leadQuery) use ($search) {
                    $leadQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });

                $q->orWhereHas('property', function ($propertyQuery) use ($search) {
                    $propertyQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('property_code', 'like', "%{$search}%");
                });
            });
        }

        // Filter by status.
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Filter by scheduled date.
        if (!empty($validated['date_from'])) {
            $query->whereDate('scheduled_at', '>=', $validated['date_from']);
        }

        if (!empty($validated['date_to'])) {
            $query->whereDate('scheduled_at', '<=', $validated['date_to']);
        }

        $perPage = $validated['per_page'] ?? 10;

        $visits = $query
            ->orderByDesc('scheduled_at')
            ->paginate($perPage);

        $items = $visits->getCollection()->map(function ($visit) {
            return [
                'id' => $visit->id,
                'scheduled_at' => $visit->scheduled_at?->format('d M Y, h:i A'),
                'status' => $visit->status,

                'lead' => [
                    'id' => $visit->lead?->id,
                    'name' => $visit->lead?->name ?? 'N/A',
                    'phone' => $visit->lead?->phone ?? 'N/A',
                ],

                'property' => [
                    'id' => $visit->property?->id,
                    'title' => $visit->property?->title ?? 'N/A',
                    'property_code' => $visit->property?->property_code ?? 'N/A',
                ],

                'assigned_user' => [
                    'id' => $visit->assignedUser?->id,
                    'name' => $visit->assignedUser?->name ?? 'Unassigned',
                ],

                'meeting_point' => $visit->meeting_point,
                'customer_notes' => $visit->customer_notes,
                'internal_notes' => $visit->internal_notes,
                'scheduled_at_input' => $visit->scheduled_at?->format('Y-m-d\TH:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Site visits fetched successfully.',
            'data' => $items,
            'meta' => [
                'current_page' => $visits->currentPage(),
                'last_page' => $visits->lastPage(),
                'per_page' => $visits->perPage(),
                'total' => $visits->total(),
                'from' => $visits->firstItem(),
                'to' => $visits->lastItem(),
            ],
        ]);
    }

    /**
     * Fetch site visit dashboard statistics.
     */
    public function statistics()
    {
        $baseQuery = SiteVisit::query();

        $total = (clone $baseQuery)->count();

        $scheduled = (clone $baseQuery)
            ->whereIn('status', ['scheduled', 'confirmed', 'rescheduled'])
            ->count();

        $completed = (clone $baseQuery)
            ->where('status', 'completed')
            ->count();

        $cancelled = (clone $baseQuery)
            ->where('status', 'cancelled')
            ->count();

        $today = (clone $baseQuery)
            ->whereDate('scheduled_at', today())
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Site visit statistics fetched successfully.',
            'data' => [
                'total' => $total,
                'scheduled' => $scheduled,
                'completed' => $completed,
                'cancelled' => $cancelled,
                'today' => $today,
            ],
        ]);
    }


    /**
     * Return dropdown options for the schedule form.
     */
    public function options()
    {
        $leads = Lead::query()
            ->whereNotIn('status', ['converted', 'lost'])
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $properties = Property::query()
            ->where('status', 'published')
            ->orderBy('title')
            ->get(['id', 'title', 'property_code']);

        $agents = User::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => [
                'leads' => $leads,
                'properties' => $properties,
                'agents' => $agents,
            ],
        ]);
    }

    /**
     * Schedule a new site visit.
     */
    public function store(Request $request, SiteVisitService $service)
    {
        $validated = $request->validate([
            'lead_id' => [
                'required',
                Rule::exists('leads', 'id')->whereNull('deleted_at'),
            ],

            'property_id' => [
                'required',
                Rule::exists('properties', 'id')->whereNull('deleted_at'),
            ],

            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],

            'scheduled_at' => [
                'required',
                'date',
                'after:now',
            ],

            'meeting_point' => ['nullable', 'string', 'max:255'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit = $service->create(
            $validated,
            (int) $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit scheduled successfully.',
            'data' => [
                'id' => $visit->id,
            ],
        ], 201);
    }

    /**
     * Update editable site visit details.
     *
     * Date/time changes are handled by the reschedule workflow.
     */
    public function update(
        Request $request,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $validated = $request->validate([
            'meeting_point' => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $service->update($siteVisit, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Site visit details updated successfully.',
            'data' => [
                'id' => $siteVisit->id,
            ],
        ]);
    }


    /**
     * Reschedule an existing site visit.
     */
    public function reschedule(
        Request $request,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $validated = $request->validate([
            'scheduled_at' => [
                'required',
                'date',
                'after:now',
            ],
        ]);

        $visit = $service->reschedule($siteVisit, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Site visit rescheduled successfully.',
            'data' => [
                'id' => $visit->id,
                'status' => $visit->status,
                'scheduled_at' => $visit->scheduled_at,
            ],
        ]);
    }

    /**
     * Reassign a site visit to another active agent.
     */
    public function assign(
        Request $request,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $validated = $request->validate([
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ]);

        $visit = $service->assign(
            $siteVisit,
            (int) $validated['assigned_to']
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit assigned successfully.',
            'data' => [
                'id' => $visit->id,
                'assigned_to' => $visit->assigned_to,
            ],
        ]);
    }


    /**
     * Complete a site visit.
     */
    public function complete(
        Request $request,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $validated = $request->validate([
            'feedback' => ['nullable', 'string', 'max:3000'],

            'outcome' => [
                'required',
                Rule::in([
                    'interested',
                    'not_interested',
                    'negotiation',
                    'follow_up_required',
                    'other',
                ]),
            ],

            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->complete($siteVisit, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Site visit marked as completed successfully.',
        ]);
    }

    /**
     * Mark a site visit as no-show.
     */
    public function noShow(
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $service->markNoShow($siteVisit);

        return response()->json([
            'success' => true,
            'message' => 'Site visit marked as no-show.',
        ]);
    }

    /**
     * Cancel a site visit.
     */
    public function cancel(
        Request $request,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $validated = $request->validate([
            'cancellation_reason' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],
        ]);

        $service->cancel(
            $siteVisit,
            $validated['cancellation_reason']
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit cancelled successfully.',
        ]);
    }


    /**
     * Return site visits for the requested calendar date range.
     */
    public function calendarData(Request $request)
    {
        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
        ]);

        $start = Carbon::parse($validated['start'])->startOfDay();
        $end = Carbon::parse($validated['end'])->endOfDay();

        $visits = DB::table('site_visits')
            ->leftJoin('leads', 'site_visits.lead_id', '=', 'leads.id')
            ->leftJoin('properties', 'site_visits.property_id', '=', 'properties.id')
            ->leftJoin('users as agents', 'site_visits.assigned_to', '=', 'agents.id')
            ->whereBetween('site_visits.scheduled_at', [$start, $end])
            ->whereNull('site_visits.deleted_at')
            ->select([
                'site_visits.id',
                'site_visits.lead_id',
                'site_visits.property_id',
                'site_visits.assigned_to',
                'site_visits.scheduled_at',
                'site_visits.status',
                'site_visits.meeting_point',
                'leads.name as lead_name',
                'leads.phone as lead_phone',
                'properties.title as property_title',
                'properties.property_code',
                'agents.name as agent_name',
            ])
            ->orderBy('site_visits.scheduled_at')
            ->get();

        $events = $visits->map(function ($visit) {
            return [
                'id' => $visit->id,
                'title' => $visit->lead_name ?: 'Unknown Customer',
                'start' => Carbon::parse($visit->scheduled_at)->toIso8601String(),
                'status' => $visit->status,
                'lead' => [
                    'id' => $visit->lead_id,
                    'name' => $visit->lead_name,
                    'phone' => $visit->lead_phone,
                ],
                'property' => [
                    'id' => $visit->property_id,
                    'title' => $visit->property_title,
                    'property_code' => $visit->property_code,
                ],
                'agent' => [
                    'id' => $visit->assigned_to,
                    'name' => $visit->agent_name,
                ],
                'meeting_point' => $visit->meeting_point,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

}
