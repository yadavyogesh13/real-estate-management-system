<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicWebsiteService;

class PublicHomeController extends Controller
{
    public function __construct(
        protected PublicWebsiteService $service
    ) {}

    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Homepage data retrieved successfully.',
            'data' => $this->service->homepage(),
        ]);
    }
}