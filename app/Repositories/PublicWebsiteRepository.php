<?php

namespace App\Repositories;

use App\Models\Amenity;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Page;
use App\Models\Property;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;

class PublicWebsiteRepository
{
    /**
     * Public properties only.
     */
    private function publishedProperties(): Builder
    {
        return Property::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->whereHas('location', function ($query) {
                $query->where('is_active', true);
            });
    }

    /**
     * Public blogs only.
     */
    private function publishedBlogs(): Builder
    {
        return Blog::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function homepageProperties(int $limit = 8)
    {
        return $this->publishedProperties()
            ->with([
                'category',
                'location',
                'primaryImage',
                'images',
            ])
            ->where('is_featured', true)
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function latestProperties(int $limit = 8)
    {
        return $this->publishedProperties()
            ->with(['category', 'location', 'primaryImage'])
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function searchProperties(array $filters)
    {
        $query = $this->publishedProperties()
            ->with(['category', 'location', 'primaryImage']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['listing_type'])) {
            $query->where('listing_type', $filters['listing_type']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (isset($filters['bedrooms'])) {
            $query->where('bedrooms', $filters['bedrooms']);
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['min_area'])) {
            $query->where('area', '>=', $filters['min_area']);
        }

        if (isset($filters['max_area'])) {
            $query->where('area', '<=', $filters['max_area']);
        }

        switch ($filters['sort_by'] ?? 'latest') {
            case 'price_low_to_high':
                $query->orderBy('price');
                break;

            case 'price_high_to_low':
                $query->orderByDesc('price');
                break;

            case 'area_low_to_high':
                $query->orderBy('area');
                break;

            case 'area_high_to_low':
                $query->orderByDesc('area');
                break;

            default:
                $query->latest('published_at');
                break;
        }

        return $query->paginate($filters['per_page'] ?? 12);
    }

    public function findPropertyBySlug(string $slug): ?Property
    {
        return $this->publishedProperties()
            ->with([
                'category',
                'location',
                'images',
                'primaryImage',
                'amenities' => function ($query) {
                    $query->where('amenities.is_active', true);
                },
                'seo',
            ])
            ->where('slug', $slug)
            ->first();
    }

    public function categories()
    {
        return Category::query()
            ->where('is_active', true)
            ->with([
                'children' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('sort_order');
                },
            ])
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();
    }

    public function locations()
    {
        return Location::query()
            ->where('is_active', true)
            ->with([
                'children' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('sort_order');
                },
            ])
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();
    }

    public function amenities()
    {
        return Amenity::query()
            ->where('is_active', true)
            ->orderBy('group')
            ->orderBy('sort_order')
            ->get();
    }

    public function blogs(int $limit = 12)
    {
        return $this->publishedBlogs()
            ->with(['categories', 'author', 'seo'])
            ->latest('published_at')
            ->paginate($limit);
    }

    public function findBlogBySlug(string $slug): ?Blog
    {
        return $this->publishedBlogs()
            ->with(['categories', 'author', 'seo'])
            ->where('slug', $slug)
            ->first();
    }

    public function blogCategories()
    {
        return BlogCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function findPageBySlug(string $slug): ?Page
    {
        return Page::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('slug', $slug)
            ->first();
    }

    public function faqs()
    {
        return Faq::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function testimonials()
    {
        return Testimonial::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function socialLinks()
    {
        return SocialLink::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function publicSettings()
    {
        return Setting::query()
            ->where('is_public', true)
            ->get(['group', 'key', 'value', 'type']);
    }

    public function publishedPropertyCount(): int
    {
        return $this->publishedProperties()->count();
    }

    public function publishedBlogCount(): int
    {
        return $this->publishedBlogs()->count();
    }
}