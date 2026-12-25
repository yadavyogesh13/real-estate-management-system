<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Public\PublicBlogResource;
use App\Repositories\PublicWebsiteRepository;

class PublicBlogController extends Controller
{
    public function __construct(
        protected PublicWebsiteRepository $repository
    ) {}

    public function index()
    {
        $blogs = $this->repository->blogs(12);

        return PublicBlogResource::collection($blogs);
    }

    public function show(string $slug)
    {
        $blog = $this->repository->findBlogBySlug($slug);

        if (!$blog) {
            return response()->json([
                'success' => false,
                'message' => 'Blog not found.',
            ], 404);
        }

        return new PublicBlogResource($blog);
    }
}