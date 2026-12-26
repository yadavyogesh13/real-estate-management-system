<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeadActivityController extends Controller
{
    /**
     * Fetch lead activities.
     */
    public function index(Lead $lead)
    {
        $activities = $lead->activities()
            ->with('performedBy:id,name')
            ->orderByDesc('activity_at')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Lead activities retrieved successfully.',
            'data' => [
                'items' => $activities->items(),
                'pagination' => [
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                    'per_page' => $activities->perPage(),
                    'total' => $activities->total(),
                ],
            ],
        ]);
    }

    /**
     * Store a new lead activity.
     */
    public function store(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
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
                'nullable',
                'date',
                'after_or_equal:activity_at',
            ],
        ]);

        $activity = DB::transaction(function () use (
            $lead,
            $validated,
            $request,
            $leadService
        ) {
            return $leadService->addActivity(
                $lead,
                $validated,
                $request->user()
            );
        });

        $activity->load('performedBy:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Lead activity added successfully.',
            'data' => $activity,
        ], 201);
    }

    /**
     * Schedule or clear the next follow-up.
     */
    public function followUp(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $validated = $request->validate([
            'next_follow_up_at' => [
                'nullable',
                'date',
                'after_or_equal:now',
            ],
        ]);

        $updatedLead = $leadService->scheduleFollowUp(
            $lead,
            $validated['next_follow_up_at'] ?? null,
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead follow-up updated successfully.',
            'data' => [
                'id' => $updatedLead->id,
                'next_follow_up_at' => $updatedLead->next_follow_up_at,
            ],
        ]);
    }
}