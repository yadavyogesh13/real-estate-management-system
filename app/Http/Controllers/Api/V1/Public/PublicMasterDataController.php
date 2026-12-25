<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Public\PublicCategoryResource;
use App\Repositories\PublicWebsiteRepository;

class PublicMasterDataController extends Controller
{
    public function __construct(
        protected PublicWebsiteRepository $repository
    ) {}

    public function categories()
    {
        return PublicCategoryResource::collection(
            $this->repository->categories()
        );
    }

    public function locations()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->locations(),
        ]);
    }

    public function amenities()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->amenities(),
        ]);
    }

    public function blogCategories()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->blogCategories(),
        ]);
    }
}