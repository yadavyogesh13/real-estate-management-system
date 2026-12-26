<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreBlogRequest;
use App\Http\Requests\Api\V1\Admin\UpdateBlogRequest;
use App\Models\Blog;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BlogController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->blogs(
                $request->only(['search', 'status', 'is_featured', 'per_page'])
            ),
        ]);
    }

    public function store(StoreBlogRequest $request)
    {
        $blog = $this->service->createBlog(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Blog created successfully as draft.',
            'data' => $blog,
        ], 201);
    }

    public function show(Blog $blog)
    {
        return response()->json([
            'success' => true,
            'data' => $blog->load(['author', 'categories', 'seo']),
        ]);
    }

    public function update(UpdateBlogRequest $request, Blog $blog)
    {
        $blog = $this->service->updateBlog(
            $blog,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Blog updated successfully.',
            'data' => $blog,
        ]);
    }

    public function publish(Blog $blog)
    {
        abort_unless(
            request()->user()?->hasPermission('blog.publish'),
            403
        );

        $blog = $this->service->publishBlog($blog);

        return response()->json([
            'success' => true,
            'message' => 'Blog published successfully.',
            'data' => $blog,
        ]);
    }

    public function unpublish(Blog $blog)
    {
        abort_unless(
            request()->user()?->hasPermission('blog.publish'),
            403
        );

        $blog = $this->service->unpublishBlog($blog);

        return response()->json([
            'success' => true,
            'message' => 'Blog unpublished successfully.',
            'data' => $blog,
        ]);
    }

    public function destroy(Blog $blog)
    {
        abort_unless(
            request()->user()?->hasPermission('blog.delete'),
            403
        );

        $image = $blog->featured_image;

        $blog->delete();

        if ($image && Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }

        return response()->json([
            'success' => true,
            'message' => 'Blog deleted successfully.',
        ]);
    }
}