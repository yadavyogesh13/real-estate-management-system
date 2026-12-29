<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Repositories\Admin\MasterDataRepository;
use App\Services\Admin\MasterDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public function __construct(
        protected MasterDataRepository $repository,
        protected MasterDataService $service
    ) {}

    public function index()
    {
        return view('admin.master-data.categories.index');
    }

    public function data(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'in:0,1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $categories = $this->repository->categories($filters);

        return response()->json([
            'success' => true,
            'data' => $categories->items(),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
            ],
        ]);
    }

    public function show(Category $category)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->findCategory($category),
        ]);
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = $this->service->createCategory(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully.',
            'data' => $category,
        ], 201);
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category
    ) {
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
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $category = $this->service->changeStatus(
            $category,
            (bool) $validated['is_active']
        );

        return response()->json([
            'success' => true,
            'message' => 'Category status updated successfully.',
            'data' => $category,
        ]);
    }


    public function options()
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

}
