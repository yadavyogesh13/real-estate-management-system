<?php

namespace App\Http\Controllers\Api\V1\Admin;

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

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->amenities($request->only([
                'search', 'group', 'is_active', 'per_page',
            ])),
        ]);
    }

    public function store(StoreAmenityRequest $request)
    {
        $amenity = $this->service->createAmenity($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Amenity created successfully.',
            'data' => $amenity,
        ], 201);
    }

    public function show(Amenity $amenity)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->findAmenity($amenity),
        ]);
    }

    public function update(UpdateAmenityRequest $request, Amenity $amenity)
    {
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
        abort_unless(
            $request->user()?->hasPermission('amenity.update'),
            403,
            'You do not have permission to update amenities.'
        );

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $amenity = $this->service->changeStatus(
            $amenity,
            $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Amenity status updated successfully.',
            'data' => $amenity,
        ]);
    }
}