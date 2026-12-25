<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DashboardReportRequest;
use App\Services\DashboardService;

class ReportController extends Controller
{
    public function __construct(
        protected DashboardService $service
    ) {}

    public function leads(DashboardReportRequest $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Lead report retrieved successfully.',
            'data' => $this->service->leadReport($request->validated()),
        ]);
    }

    public function properties(DashboardReportRequest $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Property report retrieved successfully.',
            'data' => $this->service->propertyReport($request->validated()),
        ]);
    }

    public function siteVisits(DashboardReportRequest $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Site visit report retrieved successfully.',
            'data' => $this->service->siteVisitReport($request->validated()),
        ]);
    }
}