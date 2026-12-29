<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreAmenityRequest;
use App\Http\Requests\Api\V1\Admin\UpdateAmenityRequest;
use App\Models\Amenity;
use App\Repositories\Admin\MasterDataRepository;
use App\Services\Admin\MasterDataService;
use Illuminate\Http\Request;

class AmenityController extends Controller
{
    public function __construct(
        protected MasterDataRepository $repository,
        protected MasterDataService $service
    ) {}

    public function index()
    {
        return view('admin.master-data.amenities.index');
    }

    public function data(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'group' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'in:0,1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $amenities = $this->repository->amenities($filters);

        return response()->json([
            'success' => true,
            'data' => $amenities->items(),
            'meta' => [
                'current_page' => $amenities->currentPage(),
                'last_page' => $amenities->lastPage(),
                'per_page' => $amenities->perPage(),
                'total' => $amenities->total(),
            ],
        ]);
    }

    public function show(Amenity $amenity)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->findAmenity($amenity),
        ]);
    }

    public function store(StoreAmenityRequest $request)
    {
        $amenity = $this->service->createAmenity(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Amenity created successfully.',
            'data' => $amenity,
        ], 201);
    }

    public function update(
        UpdateAmenityRequest $request,
        Amenity $amenity
    ) {
        $amenity = $this->service->updateAmenity(
            $amenity,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Amenity updated successfully.',
            'data' => $amenity,
        ]);
    }

    public function status(Request $request, Amenity $amenity)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $amenity = $this->service->changeStatus(
            $amenity,
            (bool) $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Amenity status updated successfully.',
            'data' => $amenity,
        ]);
    }

    public function options()
    {
        $groups = Amenity::query()
            ->whereNotNull('group')
            ->where('group', '!=', '')
            ->distinct()
            ->orderBy('group')
            ->pluck('group')
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'groups' => $groups,
            ],
        ]);
    }
}
