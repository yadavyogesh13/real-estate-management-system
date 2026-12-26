<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreFaqRequest;
use App\Http\Requests\Api\V1\Admin\UpdateFaqRequest;
use App\Models\Faq;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->faqs(
                $request->only(['search', 'category', 'is_active', 'per_page'])
            ),
        ]);
    }

    public function store(StoreFaqRequest $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'FAQ created successfully.',
            'data' => $this->service->createFaq($request->validated()),
        ], 201);
    }

    public function show(Faq $faq)
    {
        return response()->json([
            'success' => true,
            'data' => $faq,
        ]);
    }

    public function update(UpdateFaqRequest $request, Faq $faq)
    {
        return response()->json([
            'success' => true,
            'message' => 'FAQ updated successfully.',
            'data' => $this->service->updateFaq($faq, $request->validated()),
        ]);
    }

    public function status(Request $request, Faq $faq)
    {
        abort_unless(
            $request->user()?->hasPermission('faq.update'),
            403
        );

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'FAQ status updated successfully.',
            'data' => $this->service->changeStatus($faq, $data['is_active']),
        ]);
    }

    public function destroy(Faq $faq)
    {
        abort_unless(
            request()->user()?->hasPermission('faq.delete'),
            403
        );

        $faq->delete();

        return response()->json([
            'success' => true,
            'message' => 'FAQ deleted successfully.',
        ]);
    }
}