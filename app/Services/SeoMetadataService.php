<?php

namespace App\Services;

use App\Models\Blog;
use App\Models\Page;
use App\Models\Property;

class SeoMetadataService
{
    public function property(Property $property): array
    {
        $seo = $property->seo;

        return $this->build([
            'title' => $seo?->meta_title ?: $property->title,
            'description' => $seo?->meta_description
                ?: $this->plainText($property->description),
            'keywords' => $seo?->meta_keywords,
            'canonical' => $seo?->canonical_url
                ?: url('/properties/' . $property->slug),
            'robots' => $seo?->robots ?: 'index,follow',
            'image' => $seo?->og_image ?: $property->primaryImage?->image_path,
            'type' => 'product',
        ]);
    }

    public function blog(Blog $blog): array
    {
        $seo = $blog->seo;

        return $this->build([
            'title' => $seo?->meta_title ?: $blog->title,
            'description' => $seo?->meta_description
                ?: $this->plainText($blog->excerpt ?: $blog->content),
            'keywords' => $seo?->meta_keywords,
            'canonical' => $seo?->canonical_url
                ?: url('/blogs/' . $blog->slug),
            'robots' => $seo?->robots ?: 'index,follow',
            'image' => $seo?->og_image ?: $blog->featured_image,
            'type' => 'article',
        ]);
    }

    public function page(Page $page): array
    {
        return $this->build([
            'title' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description
                ?: $this->plainText($page->content),
            'keywords' => $page->meta_keywords,
            'canonical' => $page->canonical_url ?: url('/pages/' . $page->slug),
            'robots' => $page->robots ?: 'index,follow',
            'image' => $page->featured_image,
            'type' => 'website',
        ]);
    }

    private function build(array $data): array
    {
        return [
            'title' => $this->limit($data['title'] ?? '', 70),
            'description' => $this->limit($data['description'] ?? '', 170),
            'keywords' => $data['keywords'] ?? null,
            'canonical' => $data['canonical'] ?? null,
            'robots' => $data['robots'] ?? 'index,follow',
            'image' => $this->imageUrl($data['image'] ?? null),
            'type' => $data['type'] ?? 'website',
        ];
    }

    private function plainText(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }

    private function limit(?string $value, int $length): string
    {
        return mb_substr(trim((string) $value), 0, $length);
    }

    private function imageUrl(?string $image): ?string
    {
        if (!$image) {
            return null;
        }

        if (str_starts_with($image, 'http://') ||
            str_starts_with($image, 'https://')) {
            return $image;
        }

        return asset('storage/' . ltrim($image, '/'));
    }
}