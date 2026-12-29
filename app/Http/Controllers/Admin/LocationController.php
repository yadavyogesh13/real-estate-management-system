<?php

namespace App\Http\Controllers\Admin;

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

    public function index()
    {
        return view('admin.master-data.locations.index');
    }

    public function data(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'location_type' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'in:0,1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $locations = $this->repository->locations($filters);

        return response()->json([
            'success' => true,
            'data' => $locations->items(),
            'meta' => [
                'current_page' => $locations->currentPage(),
                'last_page' => $locations->lastPage(),
                'per_page' => $locations->perPage(),
                'total' => $locations->total(),
            ],
        ]);
    }

    public function show(Location $location)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->findLocation($location),
        ]);
    }

    public function store(StoreLocationRequest $request)
    {
        $location = $this->service->createLocation(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function update(
        UpdateLocationRequest $request,
        Location $location
    ) {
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
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $location = $this->service->changeStatus(
            $location,
            (bool) $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Location status updated successfully.',
            'data' => $location,
        ]);
    }


    public function options()
    {
        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'parent_id',
                'location_type',
            ]);

        return response()->json([
            'success' => true,
            'data' => $locations,
        ]);
    }

}
