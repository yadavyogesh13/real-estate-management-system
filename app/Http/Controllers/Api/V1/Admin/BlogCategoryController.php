<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreBlogCategoryRequest;
use App\Http\Requests\Api\V1\Admin\UpdateBlogCategoryRequest;
use App\Models\BlogCategory;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;

class BlogCategoryController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->blogCategories(
                $request->only(['search', 'is_active', 'per_page'])
            ),
        ]);
    }

    public function store(StoreBlogCategoryRequest $request)
    {
        $category = $this->service->createBlogCategory($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Blog category created successfully.',
            'data' => $category,
        ], 201);
    }

    public function show(BlogCategory $blogCategory)
    {
        return response()->json([
            'success' => true,
            'data' => $blogCategory->load(['parent', 'children']),
        ]);
    }

    public function update(
        UpdateBlogCategoryRequest $request,
        BlogCategory $blogCategory
    ) {
        $category = $this->service->updateBlogCategory(
            $blogCategory,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Blog category updated successfully.',
            'data' => $category,
        ]);
    }

    public function status(Request $request, BlogCategory $blogCategory)
    {
        abort_unless(
            $request->user()?->hasPermission('blog_category.update'),
            403
        );

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->service->changeStatus(
                $blogCategory,
                $data['is_active']
            ),
        ]);
    }

    public function destroy(BlogCategory $blogCategory)
    {
        abort_unless(
            request()->user()?->hasPermission('blog_category.delete'),
            403
        );

        if ($blogCategory->blogs()->exists() || $blogCategory->children()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This category has blogs or child categories. Deactivate it instead.',
            ], 422);
        }

        $blogCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Blog category deleted successfully.',
        ]);
    }
}