<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\PropertyAnalyticsRequest;
use App\Models\Property;
use App\Services\PropertyAnalyticsService;

class PropertyAnalyticsController extends Controller
{
    public function __construct(
        private PropertyAnalyticsService $service
    ) {}

    public function overview(PropertyAnalyticsRequest $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->service->overview($request->validated()),
        ]);
    }

    public function topProperties(PropertyAnalyticsRequest $request)
    {
        $filters = $request->validated();
        $limit = (int) ($filters['limit'] ?? 10);

        return response()->json([
            'success' => true,
            'data' => $this->service->topProperties($filters, $limit),
        ]);
    }

    public function propertyViews(
        PropertyAnalyticsRequest $request,
        Property $property
    ) {
        return response()->json([
            'success' => true,
            'data' => $this->service->propertyDetails(
                $property,
                $request->validated()
            ),
        ]);
    }
}