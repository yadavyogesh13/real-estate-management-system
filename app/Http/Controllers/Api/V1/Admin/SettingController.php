<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateSettingsRequest;
use App\Repositories\Admin\CmsRepository;
use App\Services\Admin\CmsService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(
        protected CmsRepository $repository,
        protected CmsService $service
    ) {}

    public function index(Request $request)
    {
        abort_unless(
            $request->user()?->hasPermission('setting.view'),
            403
        );

        return response()->json([
            'success' => true,
            'data' => $this->repository->settings(
                $request->query('group')
            )->groupBy('group'),
        ]);
    }

    public function update(UpdateSettingsRequest $request)
    {
        $this->service->updateSettings(
            $request->validated('settings')
        );

        return response()->json([
            'success' => true,
            'message' => 'Website settings updated successfully.',
        ]);
    }
}