<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\ActivityLogger;
use App\Services\LeadService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadActivityController extends Controller
{
    public function __construct(
        protected LeadService $leadService,
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * List activities for a lead.
     */
    public function index(int $lead)
    {
        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $activities = $record->activities()
            ->with('performedBy:id,name')
            ->latest('activity_at')
            ->paginate(20);

        return ApiResponse::success([
            'items' => $activities->items(),
            'pagination' => [
                'current_page' => $activities->currentPage(),
                'last_page' => $activities->lastPage(),
                'total' => $activities->total(),
            ],
        ], 'Lead activities retrieved successfully.');
    }

    /**
     * Add a new activity.
     */
    public function store(Request $request, int $lead)
    {
        $validated = $request->validate([
            'activity_type' => [
                'required',
                Rule::in([
                    'call',
                    'whatsapp',
                    'email',
                    'meeting',
                    'note',
                ]),
            ],

            'subject' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'outcome' => ['nullable', 'string', 'max:100'],

            'activity_at' => ['nullable', 'date'],

            'next_follow_up_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'metadata' => ['nullable', 'array'],
        ]);

        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $activity = $this->leadService->addActivity(
            $record,
            $validated,
            $request->user()
        );

        $this->activityLogger->log(
            action: 'lead.activity_created',
            subject: $record,
            description: 'A lead activity was recorded.',
            properties: [
                'activity_type' => $activity->activity_type,
                'activity_id' => $activity->id,
            ],
            request: $request
        );

        return ApiResponse::success(
            $activity,
            'Lead activity added successfully.',
            201
        );
    }
}
