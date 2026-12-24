<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreLeadRequest;
use App\Http\Requests\Api\V1\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Models\User;
use App\Repositories\LeadRepository;
use App\Services\ActivityLogger;
use App\Services\LeadService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function __construct(
        protected LeadRepository $repository,
        protected LeadService $leadService,
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * List leads with filters.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],

            'status' => [
                'nullable',
                Rule::in([
                    'new',
                    'contacted',
                    'qualified',
                    'visit_scheduled',
                    'negotiation',
                    'converted',
                    'lost',
                ]),
            ],

            'priority' => [
                'nullable',
                Rule::in(['low', 'medium', 'high', 'urgent']),
            ],

            'source' => ['nullable', 'string', 'max:50'],

            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],

            'preferred_category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'preferred_location_id' => [
                'nullable',
                'integer',
                'exists:locations,id',
            ],

            'min_budget' => ['nullable', 'numeric', 'min:0'],
            'max_budget' => ['nullable', 'numeric', 'min:0'],

            'follow_up_due' => ['nullable', 'boolean'],
            'unassigned' => ['nullable', 'boolean'],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'created_at',
                    'name',
                    'next_follow_up_at',
                    'last_contacted_at',
                    'budget_max',
                ]),
            ],

            'sort_direction' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $leads = $this->repository->paginate($filters);

        return ApiResponse::success([
            'items' => LeadResource::collection($leads->items()),
            'pagination' => [
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
                'per_page' => $leads->perPage(),
                'total' => $leads->total(),
            ],
        ], 'Leads retrieved successfully.');
    }

    /**
     * Create lead.
     */
    public function store(StoreLeadRequest $request)
    {
        $lead = $this->leadService->create(
            $request->validated(),
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.created',
            subject: $lead,
            description: 'A new lead was created.',
            properties: [
                'name' => $lead->name,
                'phone' => $lead->phone,
                'source' => $lead->source,
            ],
            request: $request
        );

        return ApiResponse::success(
            new LeadResource($lead),
            'Lead created successfully.',
            201
        );
    }

    /**
     * Get lead details.
     */
    public function show(int $lead)
    {
        $record = $this->repository->findById($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        return ApiResponse::success(
            new LeadResource($record),
            'Lead retrieved successfully.'
        );
    }

    /**
     * Update lead.
     */
    public function update(UpdateLeadRequest $request, int $lead)
    {
        $record = $this->repository->findById($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        if (in_array($record->status, ['converted', 'lost'], true)) {
            return ApiResponse::error(
                'Closed leads cannot be edited.',
                422
            );
        }

        $updated = $this->leadService->update(
            $record,
            $request->validated(),
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.updated',
            subject: $updated,
            description: 'Lead information was updated.',
            properties: ['lead_id' => $updated->id],
            request: $request
        );

        return ApiResponse::success(
            new LeadResource($updated),
            'Lead updated successfully.'
        );
    }

    /**
     * Soft delete lead.
     */
    public function destroy(Request $request, int $lead)
    {
        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $this->activityLogger->log(
            action: 'lead.deleted',
            subject: $record,
            description: 'Lead was soft deleted.',
            properties: ['lead_id' => $record->id],
            request: $request
        );

        $this->repository->delete($record);

        return ApiResponse::success(
            null,
            'Lead deleted successfully.'
        );
    }

    /**
     * Assign lead to an active user.
     */
    public function assign(Request $request, int $lead)
    {
        $validated = $request->validate([
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where(fn ($query) => $query->where('status', 'active')),
            ],
        ]);

        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        if (in_array($record->status, ['converted', 'lost'], true)) {
            return ApiResponse::error(
                'Closed leads cannot be reassigned.',
                422
            );
        }

        $assignee = User::where('status', 'active')
            ->find($validated['assigned_to']);

        if (!$assignee) {
            return ApiResponse::error('Active agent not found.', 404);
        }

        $updated = $this->leadService->assign(
            $record,
            $assignee,
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.assigned',
            subject: $updated,
            description: 'Lead assigned to an agent.',
            properties: [
                'assigned_to' => $assignee->id,
            ],
            request: $request
        );

        return ApiResponse::success(
            new LeadResource($updated),
            'Lead assigned successfully.'
        );
    }

    /**
     * Update pipeline status.
     */
    public function updateStatus(Request $request, int $lead)
    {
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

        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $updated = $this->leadService->updateStatus(
            $record,
            $validated['status'],
            $request->user()
        );

        return ApiResponse::success(
            new LeadResource($updated),
            'Lead status updated successfully.'
        );
    }

    /**
     * Schedule or clear follow-up.
     */
    public function followUp(Request $request, int $lead)
    {
        $validated = $request->validate([
            'next_follow_up_at' => [
                'present',
                'nullable',
                'date',
            ],
        ]);

        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $updated = $this->leadService->scheduleFollowUp(
            $record,
            $validated['next_follow_up_at'],
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.follow_up_updated',
            subject: $updated,
            description: 'Lead follow-up date was updated.',
            properties: [
                'next_follow_up_at' => $updated->next_follow_up_at,
            ],
            request: $request
        );

        return ApiResponse::success(
            new LeadResource($updated),
            'Lead follow-up updated successfully.'
        );
    }

    /**
     * Convert lead.
     */
    public function convert(Request $request, int $lead)
    {
        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $updated = $this->leadService->convert(
            $record,
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.converted',
            subject: $updated,
            description: 'Lead converted successfully.',
            properties: ['lead_id' => $updated->id],
            request: $request
        );

        return ApiResponse::success(
            new LeadResource($updated),
            'Lead converted successfully.'
        );
    }

    /**
     * Mark lead as lost.
     */
    public function markLost(Request $request, int $lead)
    {
        $validated = $request->validate([
            'lost_reason' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $updated = $this->leadService->markLost(
            $record,
            $validated['lost_reason'],
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.marked_lost',
            subject: $updated,
            description: 'Lead marked as lost.',
            properties: [
                'lost_reason' => $updated->lost_reason,
            ],
            request: $request
        );

        return ApiResponse::success(
            new LeadResource($updated),
            'Lead marked as lost.'
        );
    }
}
