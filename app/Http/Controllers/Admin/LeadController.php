<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Http\Request;
use App\Services\LeadService;
use App\Http\Requests\Api\V1\StoreLeadRequest;
use App\Http\Requests\Api\V1\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    /**
     * Display the Lead Management page.
     */
    public function index()
    {
        return view('admin.leads.index');
    }

    /**
     * Display the lead details page.
     */
    public function showPage(Lead $lead)
    {
        return view('admin.leads.show', compact('lead'));
    }

    /**
     * Return lead details as JSON for AJAX.
     */
    public function show(Lead $lead)
    {
        $lead->load([
            'assignedTo',
            'creator',
            'preferredCategory',
            'preferredLocation',
            'properties',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead details fetched successfully.',
            'data' => (new LeadResource($lead))->resolve(),
        ]);
    }

    /**
     * Return leads using AJAX.
     */
    public function data(Request $request)
    {
        $query = Lead::query()
            ->leftJoin('users as agents', 'agents.id', '=', 'leads.assigned_to')
            ->leftJoin('categories', 'categories.id', '=', 'leads.preferred_category_id')
            ->leftJoin('locations', 'locations.id', '=', 'leads.preferred_location_id')
            ->select([
                'leads.*',
                'agents.name as assigned_agent_name',
                'categories.name as preferred_category_name',
                'locations.name as preferred_location_name',
            ]);

        if ($request->filled('lead_id')) {
            $query->where('leads.id', $request->integer('lead_id'));
        }

        // Search by name, email, phone or alternate phone.
        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('leads.name', 'LIKE', "%{$search}%")
                    ->orWhere('leads.email', 'LIKE', "%{$search}%")
                    ->orWhere('leads.phone', 'LIKE', "%{$search}%")
                    ->orWhere('leads.alternate_phone', 'LIKE', "%{$search}%");
            });
        }

        // Filter by lead status.
        if ($request->filled('status')) {
            $query->where('leads.status', $request->input('status'));
        }

        // Filter by lead source.
        if ($request->filled('source')) {
            $query->where('leads.source', $request->input('source'));
        }

        // Filter by priority.
        if ($request->filled('priority')) {
            $query->where('leads.priority', $request->input('priority'));
        }

        // Filter by assigned agent.
        if ($request->filled('assigned_to')) {
            $query->where('leads.assigned_to', $request->input('assigned_to'));
        }

        // Filter by preferred property listing type.
        if ($request->filled('listing_type')) {
            $query->where(
                'leads.preferred_listing_type',
                $request->input('listing_type')
            );
        }

        // Date filters.
        if ($request->filled('date_from')) {
            $query->whereDate('leads.created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('leads.created_at', '<=', $request->input('date_to'));
        }

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $leads = $query
            ->orderByDesc('leads.created_at')
            ->paginate($perPage);

        // Statistics use the complete lead dataset, not the filtered result.
        $statistics = [
            'total' => Lead::count(),
            'new' => Lead::where('status', 'new')->count(),
            'qualified' => Lead::where('status', 'qualified')->count(),
            'converted' => Lead::where('status', 'converted')->count(),
            'lost' => Lead::where('status', 'lost')->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Leads fetched successfully.',
            'data' => $leads->items(),
            'meta' => [
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
                'per_page' => $leads->perPage(),
                'total' => $leads->total(),
                'from' => $leads->firstItem(),
                'to' => $leads->lastItem(),
            ],
            'statistics' => $statistics,
        ]);
    }

    /**
     * Return options for the lead filters.
     */
    public function options()
    {
        $agents = User::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => [
                'agents' => $agents,
                'categories' => $categories,
                'locations' => $locations,
                'statuses' => [
                    ['value' => 'new', 'label' => 'New'],
                    ['value' => 'contacted', 'label' => 'Contacted'],
                    ['value' => 'qualified', 'label' => 'Qualified'],
                    ['value' => 'visit_scheduled', 'label' => 'Visit Scheduled'],
                    ['value' => 'negotiation', 'label' => 'Negotiation'],
                    ['value' => 'converted', 'label' => 'Converted'],
                    ['value' => 'lost', 'label' => 'Lost'],
                ],
                'sources' => [
                    'website',
                    'whatsapp',
                    'facebook',
                    'instagram',
                    'google',
                    'referral',
                    'walk_in',
                    'phone',
                    'other',
                ],
                'priorities' => [
                    'low',
                    'medium',
                    'high',
                    'urgent',
                ],
            ],
        ]);
    }

    /**
     * Create a new lead.
     */
    public function store(StoreLeadRequest $request, LeadService $leadService)
    {
        $lead = $leadService->create(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead created successfully.',
            'data' => (new LeadResource($lead))->resolve(),
        ], 201);
    }

    /**
     * Return lead details for editing.
     */
    public function editData(Lead $lead)
    {
        $lead->load([
            'assignedTo',
            'preferredCategory',
            'preferredLocation',
            'properties',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead details fetched successfully.',
            'data' => (new LeadResource($lead))->resolve(),
        ]);
    }

    /**
     * Update an existing lead.
     */
    public function update(
        UpdateLeadRequest $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $updatedLead = $leadService->update(
            $lead,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead updated successfully.',
            'data' => (new LeadResource($updatedLead))->resolve(),
        ]);
    }

    /**
     * Assign lead to an active user.
     */
    public function assign(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $validated = $request->validate([
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('status', 'active')
                ),
            ],
        ]);

        $assigneeId = $validated['assigned_to'] ?? null;
        $assignee = !empty($assigneeId)
            ? User::findOrFail($assigneeId)
            : null;

        $updatedLead = $leadService->assign(
            $lead,
            $assignee,
            $request->user()
        );

        $updatedLead->load('assignedTo:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Lead assigned successfully.',
            'data' => $updatedLead,
        ]);
    }


    /**
     * Update lead status.
     */
    public function updateStatus(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'new',
                    'contacted',
                    'qualified',
                    'visit_scheduled',
                    'negotiation',
                ]),
            ],
        ]);

        $updatedLead = $leadService->updateStatus(
            $lead,
            $validated['status'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead status updated successfully.',
            'data' => $updatedLead,
        ]);
    }


    /**
     * Update lead priority.
     */
    public function updatePriority(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $validated = $request->validate([
            'priority' => [
                'required',
                Rule::in([
                    'low',
                    'medium',
                    'high',
                    'urgent',
                ]),
            ],
        ]);

        $updatedLead = $leadService->update(
            $lead,
            ['priority' => $validated['priority']],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead priority updated successfully.',
            'data' => $updatedLead,
        ]);
    }

    /**
     * Convert a lead.
     */
    public function convert(
        Lead $lead,
        LeadService $leadService
    ) {
        if (in_array($lead->status, ['converted', 'lost'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This lead has already been closed.',
            ], 422);
        }

        $updatedLead = $leadService->convert(
            $lead,
            request()->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead converted successfully.',
            'data' => $updatedLead->fresh(),
        ]);
    }


    /**
     * Mark a lead as lost.
     */
    public function markLost(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
        ]);

        if (in_array($lead->status, ['converted', 'lost'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This lead has already been closed.',
            ], 422);
        }

        $updatedLead = $leadService->markLost(
            $lead,
            $validated['reason'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead marked as lost successfully.',
            'data' => $updatedLead->fresh(),
        ]);
    }

    /**
 * Bulk assign selected leads to an active user.
 */
public function bulkAssign(Request $request, LeadService $leadService)
{
    $validated = $request->validate([
        'lead_ids' => ['required', 'array', 'min:1', 'max:100'],
        'lead_ids.*' => ['required', 'integer', 'distinct', 'exists:leads,id'],
        'assigned_to' => [
            'required',
            'integer',
            Rule::exists('users', 'id')->where('status', 'active'),
        ],
    ]);

    $assignee = User::findOrFail($validated['assigned_to']);
    $performedBy = $request->user();

    DB::transaction(function () use (
        $validated,
        $assignee,
        $performedBy,
        $leadService
    ) {
        $leads = Lead::whereIn('id', $validated['lead_ids'])
            ->lockForUpdate()
            ->get();

        foreach ($leads as $lead) {
            $leadService->assign($lead, $assignee, $performedBy);
        }
    });

    return response()->json([
        'success' => true,
        'message' => 'Selected leads assigned successfully.',
    ]);
}

/**
 * Bulk update status of selected leads.
 */
public function bulkUpdateStatus(Request $request, LeadService $leadService)
{
    $validated = $request->validate([
        'lead_ids' => ['required', 'array', 'min:1', 'max:100'],
        'lead_ids.*' => ['required', 'integer', 'distinct', 'exists:leads,id'],
        'status' => [
            'required',
            Rule::in([
                'new',
                'contacted',
                'qualified',
                'visit_scheduled',
                'negotiation',
            ]),
        ],
    ]);

    DB::transaction(function () use ($validated, $leadService, $request) {
        $leads = Lead::whereIn('id', $validated['lead_ids'])
            ->lockForUpdate()
            ->get();

        foreach ($leads as $lead) {
            // Closed leads must use the dedicated convert/lost workflows.
            if (in_array($lead->status, ['converted', 'lost'], true)) {
                continue;
            }

            $leadService->updateStatus(
                $lead,
                $validated['status'],
                $request->user()
            );
        }
    });

    return response()->json([
        'success' => true,
        'message' => 'Selected leads status updated successfully. Closed leads were skipped.',
    ]);
}

/**
 * Bulk update priority of selected leads.
 */
public function bulkUpdatePriority(Request $request, LeadService $leadService)
{
    $validated = $request->validate([
        'lead_ids' => ['required', 'array', 'min:1', 'max:100'],
        'lead_ids.*' => ['required', 'integer', 'distinct', 'exists:leads,id'],
        'priority' => [
            'required',
            Rule::in(['low', 'medium', 'high', 'urgent']),
        ],
    ]);

    DB::transaction(function () use ($validated, $leadService, $request) {
        $leads = Lead::whereIn('id', $validated['lead_ids'])
            ->lockForUpdate()
            ->get();

        foreach ($leads as $lead) {
            $leadService->update(
                $lead,
                ['priority' => $validated['priority']],
                $request->user()
            );
        }
    });

    return response()->json([
        'success' => true,
        'message' => 'Selected leads priority updated successfully.',
    ]);
}

/**
 * Export leads using the currently selected filters.
 */
public function export(Request $request)
{
    $query = Lead::query()
        ->with([
            'assignedTo:id,name',
            'preferredCategory:id,name',
            'preferredLocation:id,name',
        ]);

    // Search
    if ($search = trim((string) $request->query('search'))) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('alternate_phone', 'like', "%{$search}%");
        });
    }

    // Filters
    $query
        ->when($request->filled('status'), fn ($q) =>
            $q->where('status', $request->query('status'))
        )
        ->when($request->filled('source'), fn ($q) =>
            $q->where('source', $request->query('source'))
        )
        ->when($request->filled('priority'), fn ($q) =>
            $q->where('priority', $request->query('priority'))
        )
        ->when($request->filled('assigned_to'), fn ($q) =>
            $q->where('assigned_to', $request->query('assigned_to'))
        )
        ->when($request->filled('listing_type'), fn ($q) =>
            $q->where('preferred_listing_type', $request->query('listing_type'))
        )
        ->when($request->filled('date_from'), fn ($q) =>
            $q->whereDate('created_at', '>=', $request->query('date_from'))
        )
        ->when($request->filled('date_to'), fn ($q) =>
            $q->whereDate('created_at', '<=', $request->query('date_to'))
        );

    $filename = 'leads-' . now()->format('Y-m-d-His') . '.csv';

    return response()->streamDownload(function () use ($query) {
        $file = fopen('php://output', 'w');

        // UTF-8 BOM helps Excel display names correctly.
        fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($file, [
            'Lead ID',
            'Name',
            'Phone',
            'Alternate Phone',
            'Email',
            'Source',
            'Status',
            'Priority',
            'Assigned Agent',
            'Budget Min',
            'Budget Max',
            'Listing Type',
            'Category',
            'Location',
            'Bedrooms',
            'Created At',
        ]);

        $query->orderByDesc('id')
            ->chunk(500, function ($leads) use ($file) {
                foreach ($leads as $lead) {
                    fputcsv($file, [
                        $lead->id,
                        $lead->name,
                        $lead->phone,
                        $lead->alternate_phone,
                        $lead->email,
                        $lead->source,
                        $lead->status,
                        $lead->priority,
                        $lead->assignedTo?->name,
                        $lead->budget_min,
                        $lead->budget_max,
                        $lead->preferred_listing_type,
                        $lead->preferredCategory?->name,
                        $lead->preferredLocation?->name,
                        $lead->preferred_bedrooms,
                        $lead->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

        fclose($file);
    }, $filename, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}

}