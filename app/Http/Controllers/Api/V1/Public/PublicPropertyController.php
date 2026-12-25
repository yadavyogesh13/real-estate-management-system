<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PublicPropertySearchRequest;
use App\Http\Resources\Api\V1\Public\PublicPropertyResource;
use App\Repositories\PublicWebsiteRepository;

class PublicPropertyController extends Controller
{
    public function __construct(
        protected PublicWebsiteRepository $repository
    ) {}

    public function index(PublicPropertySearchRequest $request)
    {
        $properties = $this->repository->searchProperties(
            $request->validated()
        );

        return PublicPropertyResource::collection($properties);
    }

    public function featured()
    {
        $properties = $this->repository->homepageProperties(12);

        return PublicPropertyResource::collection($properties);
    }

    public function latest()
    {
        $properties = $this->repository->latestProperties(12);

        return PublicPropertyResource::collection($properties);
    }

    public function show(string $slug)
    {
        $property = $this->repository->findPropertyBySlug($slug);

        if (!$property) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found.',
            ], 404);
        }

        return new PublicPropertyResource($property);
    }
}