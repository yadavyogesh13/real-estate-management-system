<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use App\Services\SiteVisitService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadSiteVisitController extends Controller
{
    public function options(Lead $lead)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'properties' => Property::query()
                    ->orderBy('title')
                    ->get(['id', 'title', 'property_code']),
                'agents' => User::query()
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get(['id', 'name']),
            ],
        ]);
    }

    public function index(Lead $lead, SiteVisitService $service)
    {
        $visits = $service->getLeadVisits($lead);

        return response()->json([
            'success' => true,
            'message' => 'Lead site visits fetched successfully.',
            'data' => $visits,
        ]);
    }

    public function store(Request $request, Lead $lead, SiteVisitService $service)
    {
        $this->authorizeAssignmentIfRequested($request);

        $validated = $request->validate([
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->whereNull('deleted_at'),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['lead_id'] = $lead->id;

        $visit = $service->create($validated, (int) $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Site visit scheduled successfully.',
            'data' => $visit->fresh(['lead', 'property', 'assignedUser', 'creator']),
        ], 201);
    }

    public function update(
        Request $request,
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);
        $this->ensureVisitIsOpen($siteVisit);
        $this->authorizeAssignmentIfRequested($request);

        $validated = $request->validate([
            'property_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('properties', 'id')->whereNull('deleted_at'),
            ],
            'assigned_to' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
            'scheduled_at' => ['sometimes', 'required', 'date', 'after:now'],
            'meeting_point' => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $visit = $service->update($siteVisit, $validated);

        return $this->success($visit, 'Site visit updated successfully.');
    }

    public function assign(
        Request $request,
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);
        $this->ensureVisitIsOpen($siteVisit);

        $validated = $request->validate([
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ]);

        $visit = $service->assign($siteVisit, (int) $validated['assigned_to']);

        return $this->success($visit, 'Site visit assigned successfully.');
    }

    public function confirm(
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);

        $visit = $service->confirm($siteVisit);

        return $this->success($visit, 'Site visit confirmed successfully.');
    }

    public function reschedule(
        Request $request,
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);
        $this->ensureVisitIsOpen($siteVisit);

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit = $service->reschedule($siteVisit, $validated);

        return $this->success($visit, 'Site visit rescheduled successfully.');
    }

    public function complete(
        Request $request,
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);

        $validated = $request->validate([
            'feedback' => ['nullable', 'string', 'max:3000'],
            'outcome' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit = $service->complete($siteVisit, $validated);

        return $this->success($visit, 'Site visit marked as completed.');
    }

    public function noShow(
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);

        $visit = $service->markNoShow($siteVisit);

        return $this->success($visit, 'Site visit marked as no-show.');
    }

    public function cancel(
        Request $request,
        Lead $lead,
        SiteVisit $siteVisit,
        SiteVisitService $service
    ) {
        $this->ensureVisitBelongsToLead($lead, $siteVisit);
        $this->ensureVisitIsOpen($siteVisit);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $visit = $service->cancel(
            $siteVisit,
            $validated['cancellation_reason']
        );

        return $this->success($visit, 'Site visit cancelled successfully.');
    }

    private function ensureVisitBelongsToLead(Lead $lead, SiteVisit $siteVisit): void
    {
        abort_unless(
            (int) $siteVisit->lead_id === (int) $lead->id,
            404,
            'Site visit not found for this lead.'
        );
    }

    private function authorizeAssignmentIfRequested(Request $request): void
    {
        if (array_key_exists('assigned_to', $request->all())) {
            $user = $request->user();
            abort_unless(
                $user?->role?->slug === 'admin' || $user?->hasPermission('site_visit.assign'),
                403,
                'You do not have permission to assign site visits.'
            );
        }
    }

    private function ensureVisitIsOpen(SiteVisit $siteVisit): void
    {
        abort_if(
            in_array($siteVisit->status, ['completed', 'cancelled', 'no_show'], true),
            422,
            'This site visit is already closed.'
        );
    }

    private function success(SiteVisit $visit, string $message)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $visit->fresh(['lead', 'property', 'assignedUser', 'creator']),
        ]);
    }
}