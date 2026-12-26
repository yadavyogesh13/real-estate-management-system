<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Repositories\Admin\MasterDataRepository;
use App\Services\Admin\MasterDataService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        protected MasterDataRepository $repository,
        protected MasterDataService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->categories($request->only([
                'search', 'is_active', 'per_page',
            ])),
        ]);
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = $this->service->createCategory($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully.',
            'data' => $category,
        ], 201);
    }

    public function show(Category $category)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->findCategory($category),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $category = $this->service->updateCategory(
            $category,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully.',
            'data' => $category,
        ]);
    }

    public function status(Request $request, Category $category)
    {
        abort_unless(
            $request->user()?->hasPermission('category.update'),
            403,
            'You do not have permission to update categories.'
        );

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $category = $this->service->changeStatus(
            $category,
            $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Category status updated successfully.',
            'data' => $category,
        ]);
    }
}