<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TrackPropertyViewRequest;
use App\Models\Property;
use App\Services\PropertyViewService;

class PropertyViewController extends Controller
{
    public function store(
        TrackPropertyViewRequest $request,
        Property $property,
        PropertyViewService $service
    ) {
        $result = $service->track($property, $request);

        return response()->json([
            'success' => true,
            'message' => $result['tracked']
                ? 'Property view tracked successfully.'
                : 'Recent property view already exists.',
            'data' => $result,
        ]);
    }
}