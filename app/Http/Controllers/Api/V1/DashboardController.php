<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DashboardReportRequest;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $service
    ) {}

    public function overview(DashboardReportRequest $request)
    {
        $data = $this->service->overview($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Dashboard overview retrieved successfully.',
            'data' => $data,
        ]);
    }

    public function propertyStats()
    {
        return response()->json([
            'success' => true,
            'message' => 'Property statistics retrieved successfully.',
            'data' => $this->service->propertyStats(),
        ]);
    }

    public function leadStats()
    {
        return response()->json([
            'success' => true,
            'message' => 'Lead statistics retrieved successfully.',
            'data' => $this->service->leadStats(),
        ]);
    }

    public function siteVisitStats()
    {
        return response()->json([
            'success' => true,
            'message' => 'Site visit statistics retrieved successfully.',
            'data' => $this->service->siteVisitStats(),
        ]);
    }

    public function enquiryStats()
    {
        return response()->json([
            'success' => true,
            'message' => 'Enquiry statistics retrieved successfully.',
            'data' => $this->service->enquiryStats(),
        ]);
    }

    public function agentPerformance()
    {
        return response()->json([
            'success' => true,
            'message' => 'Agent performance retrieved successfully.',
            'data' => $this->service->agentPerformance(),
        ]);
    }
}