<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignSiteVisitRequest;
use App\Http\Requests\Api\V1\CancelSiteVisitRequest;
use App\Http\Requests\Api\V1\CompleteSiteVisitRequest;
use App\Http\Requests\Api\V1\RescheduleSiteVisitRequest;
use App\Http\Requests\Api\V1\StoreSiteVisitRequest;
use App\Http\Requests\Api\V1\UpdateSiteVisitRequest;
use App\Http\Resources\SiteVisitResource;
use App\Models\SiteVisit;
use App\Repositories\SiteVisitRepository;
use App\Services\SiteVisitService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SiteVisitController extends Controller
{
    public function __construct(
        protected SiteVisitRepository $repository,
        protected SiteVisitService $service
    ) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                'in:scheduled,confirmed,completed,cancelled,rescheduled,no_show',
            ],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'property_id' => ['nullable', 'integer', 'exists:properties,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'today' => ['nullable', 'boolean'],
            'upcoming' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:150'],
            'sort_by' => ['nullable', 'in:scheduled_at,created_at,status'],
            'sort_direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $visits = $this->repository->paginate($filters);

        return response()->json([
            'success' => true,
            'message' => 'Site visits retrieved successfully.',
            'data' => SiteVisitResource::collection($visits),
            'meta' => [
                'current_page' => $visits->currentPage(),
                'last_page' => $visits->lastPage(),
                'per_page' => $visits->perPage(),
                'total' => $visits->total(),
            ],
        ]);
    }

    public function store(StoreSiteVisitRequest $request)
    {
        $visit = $this->service->create(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Property visit scheduled successfully.',
            'data' => new SiteVisitResource($visit),
        ], 201);
    }

    public function show(SiteVisit $siteVisit)
    {
        $visit = $this->repository->findById($siteVisit->id);

        return response()->json([
            'success' => true,
            'message' => 'Site visit retrieved successfully.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function update(
        UpdateSiteVisitRequest $request,
        SiteVisit $siteVisit
    ) {
        $visit = $this->service->update(
            $siteVisit,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit updated successfully.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function assign(
        AssignSiteVisitRequest $request,
        SiteVisit $siteVisit
    ) {
        $visit = $this->service->assign(
            $siteVisit,
            (int) $request->validated('assigned_to')
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit assigned successfully.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function confirm(SiteVisit $siteVisit)
    {
        $this->authorizePermission('site_visit.confirm');

        $visit = $this->service->confirm($siteVisit);

        return response()->json([
            'success' => true,
            'message' => 'Site visit confirmed successfully.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function reschedule(
        RescheduleSiteVisitRequest $request,
        SiteVisit $siteVisit
    ) {
        $visit = $this->service->reschedule(
            $siteVisit,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit rescheduled successfully.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function complete(
        CompleteSiteVisitRequest $request,
        SiteVisit $siteVisit
    ) {
        $visit = $this->service->complete(
            $siteVisit,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit marked as completed.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function noShow(SiteVisit $siteVisit)
    {
        $this->authorizePermission('site_visit.no_show');

        $visit = $this->service->markNoShow($siteVisit);

        return response()->json([
            'success' => true,
            'message' => 'Customer marked as no-show.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    public function cancel(
        CancelSiteVisitRequest $request,
        SiteVisit $siteVisit
    ) {
        $visit = $this->service->cancel(
            $siteVisit,
            $request->validated('cancellation_reason')
        );

        return response()->json([
            'success' => true,
            'message' => 'Site visit cancelled successfully.',
            'data' => new SiteVisitResource($visit),
        ]);
    }

    private function authorizePermission(string $permission): void
    {
        if (!request()->user()?->hasPermission($permission)) {
            throw new \Illuminate\Auth\Access\AuthorizationException(
                'You are not authorized to perform this action.'
            );
        }
    }
}