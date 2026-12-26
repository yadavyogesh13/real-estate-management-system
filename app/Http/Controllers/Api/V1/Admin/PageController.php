<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StorePageRequest;
use App\Http\Requests\Api\V1\Admin\UpdatePageRequest;
use App\Models\Page;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PageController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->pages(
                $request->only(['search', 'status', 'per_page'])
            ),
        ]);
    }

    public function store(StorePageRequest $request)
    {
        $page = $this->service->createPage(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Page created successfully as draft.',
            'data' => $page,
        ], 201);
    }

    public function show(Page $page)
    {
        return response()->json([
            'success' => true,
            'data' => $page->load('author'),
        ]);
    }

    public function update(UpdatePageRequest $request, Page $page)
    {
        $page = $this->service->updatePage(
            $page,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Page updated successfully.',
            'data' => $page,
        ]);
    }

    public function publish(Page $page)
    {
        abort_unless(
            request()->user()?->hasPermission('page.publish'),
            403
        );

        return response()->json([
            'success' => true,
            'message' => 'Page published successfully.',
            'data' => $this->service->publishPage($page),
        ]);
    }

    public function unpublish(Page $page)
    {
        abort_unless(
            request()->user()?->hasPermission('page.publish'),
            403
        );

        return response()->json([
            'success' => true,
            'message' => 'Page unpublished successfully.',
            'data' => $this->service->unpublishPage($page),
        ]);
    }

    public function destroy(Page $page)
    {
        abort_unless(
            request()->user()?->hasPermission('page.delete'),
            403
        );

        $image = $page->featured_image;

        $page->delete();

        if ($image && Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }

        return response()->json([
            'success' => true,
            'message' => 'Page deleted successfully.',
        ]);
    }
}