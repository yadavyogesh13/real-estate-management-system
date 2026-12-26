<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreLocationRequest;
use App\Http\Requests\Api\V1\Admin\UpdateLocationRequest;
use App\Models\Location;
use App\Repositories\Admin\MasterDataRepository;
use App\Services\Admin\MasterDataService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(
        protected MasterDataRepository $repository,
        protected MasterDataService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->locations($request->only([
                'search', 'location_type', 'is_active', 'per_page',
            ])),
        ]);
    }

    public function store(StoreLocationRequest $request)
    {
        $location = $this->service->createLocation($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function show(Location $location)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->findLocation($location),
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location)
    {
        $location = $this->service->updateLocation(
            $location,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully.',
            'data' => $location,
        ]);
    }

    public function status(Request $request, Location $location)
    {
        abort_unless(
            $request->user()?->hasPermission('location.update'),
            403,
            'You do not have permission to update locations.'
        );

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $location = $this->service->changeStatus(
            $location,
            $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Location status updated successfully.',
            'data' => $location,
        ]);
    }
}