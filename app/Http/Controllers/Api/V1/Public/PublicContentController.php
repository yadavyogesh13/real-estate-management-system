<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Repositories\PublicWebsiteRepository;

class PublicContentController extends Controller
{
    public function __construct(
        protected PublicWebsiteRepository $repository
    ) {}

    public function page(string $slug)
    {
        $page = $this->repository->findPageBySlug($slug);

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
                'featured_image' => $page->featured_image,
                'seo' => [
                    'meta_title' => $page->meta_title,
                    'meta_description' => $page->meta_description,
                    'canonical_url' => $page->canonical_url,
                    'robots' => $page->robots,
                ],
                'published_at' => $page->published_at,
            ],
        ]);
    }

    public function faqs()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->faqs(),
        ]);
    }

    public function testimonials()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->testimonials(),
        ]);
    }

    public function socialLinks()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->socialLinks(),
        ]);
    }

    public function settings()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->publicSettings(),
        ]);
    }
}