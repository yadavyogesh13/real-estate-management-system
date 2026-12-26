<?php

namespace App\Repositories\Admin;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Testimonial;

class CmsRepository
{
    public function blogCategories(array $filters = [])
    {
        return BlogCategory::query()
            ->with('parent')
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('name', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['is_active']),
                fn ($q) => $q->where('is_active', $filters['is_active'])
            )
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function blogs(array $filters = [])
    {
        return Blog::query()
            ->with(['author', 'categories', 'seo'])
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('title', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->when(
                isset($filters['is_featured']),
                fn ($q) => $q->where('is_featured', $filters['is_featured'])
            )
            ->latest()
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function pages(array $filters = [])
    {
        return Page::query()
            ->with('author')
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('title', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->latest()
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function faqs(array $filters = [])
    {
        return Faq::query()
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('question', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['category']),
                fn ($q) => $q->where('category', $filters['category'])
            )
            ->when(
                isset($filters['is_active']),
                fn ($q) => $q->where('is_active', $filters['is_active'])
            )
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function testimonials(array $filters = [])
    {
        return Testimonial::query()
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('customer_name', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['is_active']),
                fn ($q) => $q->where('is_active', $filters['is_active'])
            )
            ->when(
                isset($filters['is_featured']),
                fn ($q) => $q->where('is_featured', $filters['is_featured'])
            )
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function socialLinks(array $filters = [])
    {
        return SocialLink::query()
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('platform', 'like', '%' . $filters['search'] . '%')
            )
            ->when(
                isset($filters['is_active']),
                fn ($q) => $q->where('is_active', $filters['is_active'])
            )
            ->orderBy('sort_order')
            ->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function settings(?string $group = null)
    {
        return Setting::query()
            ->when($group, fn ($q) => $q->where('group', $group))
            ->orderBy('group')
            ->orderBy('key')
            ->get();
    }

    public function findSetting(string $group, string $key): ?Setting
    {
        return Setting::where('group', $group)
            ->where('key', $key)
            ->first();
    }
}