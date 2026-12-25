<?php

namespace App\Services;

use App\Repositories\PublicWebsiteRepository;

class PublicWebsiteService
{
    public function __construct(
        protected PublicWebsiteRepository $repository
    ) {}

    public function homepage(): array
    {
        return [
            'statistics' => [
                'published_properties' => $this->repository->publishedPropertyCount(),
                'published_blogs' => $this->repository->publishedBlogCount(),
            ],

            'featured_properties' => $this->repository->homepageProperties(),

            'latest_properties' => $this->repository->latestProperties(),

            'testimonials' => $this->repository->testimonials(),

            'faqs' => $this->repository->faqs(),

            'social_links' => $this->repository->socialLinks(),

            'settings' => $this->repository->publicSettings(),
        ];
    }
}