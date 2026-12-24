<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SiteVisitResource;
use App\Models\Lead;
use App\Services\SiteVisitService;

class LeadSiteVisitController extends Controller
{
    public function __construct(
        protected SiteVisitService $service
    ) {}

    public function index(Lead $lead)
    {
        if (!request()->user()?->hasPermission('site_visit.view')) {
            abort(403, 'You are not authorized to view site visits.');
        }

        $visits = $this->service->getLeadVisits($lead);

        return response()->json([
            'success' => true,
            'message' => 'Lead site visits retrieved successfully.',
            'data' => SiteVisitResource::collection($visits),
            'meta' => [
                'current_page' => $visits->currentPage(),
                'last_page' => $visits->lastPage(),
                'per_page' => $visits->perPage(),
                'total' => $visits->total(),
            ],
        ]);
    }
}