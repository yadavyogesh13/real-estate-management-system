<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreTestimonialRequest;
use App\Http\Requests\Api\V1\Admin\UpdateTestimonialRequest;
use App\Models\Testimonial;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TestimonialController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->testimonials(
                $request->only(['search', 'is_active', 'is_featured', 'per_page'])
            ),
        ]);
    }

    public function store(StoreTestimonialRequest $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Testimonial created successfully.',
            'data' => $this->service->createTestimonial($request->validated()),
        ], 201);
    }

    public function show(Testimonial $testimonial)
    {
        return response()->json([
            'success' => true,
            'data' => $testimonial,
        ]);
    }

    public function update(
        UpdateTestimonialRequest $request,
        Testimonial $testimonial
    ) {
        return response()->json([
            'success' => true,
            'message' => 'Testimonial updated successfully.',
            'data' => $this->service->updateTestimonial(
                $testimonial,
                $request->validated()
            ),
        ]);
    }

    public function status(Request $request, Testimonial $testimonial)
    {
        abort_unless(
            $request->user()?->hasPermission('testimonial.update'),
            403
        );

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->service->changeStatus(
                $testimonial,
                $data['is_active']
            ),
        ]);
    }

    public function destroy(Testimonial $testimonial)
    {
        abort_unless(
            request()->user()?->hasPermission('testimonial.delete'),
            403
        );

        $image = $testimonial->image;

        $testimonial->delete();

        if ($image && Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }

        return response()->json([
            'success' => true,
            'message' => 'Testimonial deleted successfully.',
        ]);
    }
}