<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreSocialLinkRequest;
use App\Http\Requests\Api\V1\Admin\UpdateSocialLinkRequest;
use App\Models\SocialLink;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;

class SocialLinkController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->socialLinks(
                $request->only(['search', 'is_active', 'per_page'])
            ),
        ]);
    }

    public function store(StoreSocialLinkRequest $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Social link created successfully.',
            'data' => $this->service->createSocialLink($request->validated()),
        ], 201);
    }

    public function show(SocialLink $socialLink)
    {
        return response()->json([
            'success' => true,
            'data' => $socialLink,
        ]);
    }

    public function update(
        UpdateSocialLinkRequest $request,
        SocialLink $socialLink
    ) {
        return response()->json([
            'success' => true,
            'message' => 'Social link updated successfully.',
            'data' => $this->service->updateSocialLink(
                $socialLink,
                $request->validated()
            ),
        ]);
    }

    public function status(Request $request, SocialLink $socialLink)
    {
        abort_unless(
            $request->user()?->hasPermission('social_link.update'),
            403
        );

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->service->changeStatus(
                $socialLink,
                $data['is_active']
            ),
        ]);
    }

    public function destroy(SocialLink $socialLink)
    {
        abort_unless(
            request()->user()?->hasPermission('social_link.delete'),
            403
        );

        $socialLink->delete();

        return response()->json([
            'success' => true,
            'message' => 'Social link deleted successfully.',
        ]);
    }
}