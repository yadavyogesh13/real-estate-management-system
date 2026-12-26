<?php

namespace App\Services\Admin;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Repositories\Admin\CmsRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CmsService
{
    public function __construct(
        protected CmsRepository $repository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Blog Categories
    |--------------------------------------------------------------------------
    */

    public function createBlogCategory(array $data): BlogCategory
    {
        return DB::transaction(
            fn () => BlogCategory::create($data)
        );
    }

    public function updateBlogCategory(
        BlogCategory $category,
        array $data
    ): BlogCategory {
        $category->update($data);

        return $category->fresh('parent');
    }

    /*
    |--------------------------------------------------------------------------
    | Blogs
    |--------------------------------------------------------------------------
    */

    public function createBlog(array $data, int $userId): Blog
    {
        return DB::transaction(function () use ($data, $userId) {
            $categoryIds = $data['category_ids'] ?? [];
            $seoData = $data['seo'] ?? [];

            unset($data['category_ids'], $data['seo']);

            if (!empty($data['featured_image']) &&
                $data['featured_image'] instanceof UploadedFile) {
                $data['featured_image'] = $data['featured_image']
                    ->store('blogs', 'public');
            }

            $data['author_id'] = $userId;
            $data['status'] = 'draft';
            $data['published_at'] = null;

            $blog = Blog::create($data);

            $blog->categories()->sync($categoryIds);

            if (!empty($seoData)) {
                $blog->seo()->create($seoData);
            }

            return $blog->load(['author', 'categories', 'seo']);
        });
    }

    public function updateBlog(Blog $blog, array $data): Blog
    {
        return DB::transaction(function () use ($blog, $data) {
            $categoryIds = $data['category_ids'] ?? null;
            $seoData = $data['seo'] ?? null;

            unset($data['category_ids'], $data['seo']);

            $oldImage = null;

            if (array_key_exists('featured_image', $data)) {
                $uploadedImage = $data['featured_image'];

                if ($uploadedImage instanceof UploadedFile) {
                    $oldImage = $blog->featured_image;
                    $data['featured_image'] = $uploadedImage->store('blogs', 'public');
                } elseif ($uploadedImage === null) {
                    $oldImage = $blog->featured_image;
                }
            }

            $blog->update($data);

            if ($categoryIds !== null) {
                $blog->categories()->sync($categoryIds);
            }

            if ($seoData !== null) {
                $blog->seo()->updateOrCreate([], $seoData);
            }

            if ($oldImage && Storage::disk('public')->exists($oldImage)) {
                Storage::disk('public')->delete($oldImage);
            }

            return $blog->fresh(['author', 'categories', 'seo']);
        });
    }

    public function publishBlog(Blog $blog): Blog
    {
        if ($blog->trashed()) {
            throw ValidationException::withMessages([
                'blog' => 'A deleted blog cannot be published.',
            ]);
        }

        $blog->update([
            'status' => 'published',
            'published_at' => $blog->published_at ?? now(),
        ]);

        return $blog->fresh(['author', 'categories', 'seo']);
    }

    public function unpublishBlog(Blog $blog): Blog
    {
        $blog->update([
            'status' => 'draft',
            'published_at' => null,
        ]);

        return $blog->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | CMS Pages
    |--------------------------------------------------------------------------
    */

    public function createPage(array $data, int $userId): Page
    {
        if (($data['featured_image'] ?? null) instanceof UploadedFile) {
            $data['featured_image'] = $data['featured_image']
                ->store('pages', 'public');
        }

        $data['author_id'] = $userId;
        $data['status'] = 'draft';
        $data['published_at'] = null;

        return Page::create($data);
    }

    public function updatePage(Page $page, array $data): Page
    {
        $oldImage = null;

        if (array_key_exists('featured_image', $data)) {
            $uploadedImage = $data['featured_image'];

            if ($uploadedImage instanceof UploadedFile) {
                $oldImage = $page->featured_image;
                $data['featured_image'] = $uploadedImage->store('pages', 'public');
            } elseif ($uploadedImage === null) {
                $oldImage = $page->featured_image;
            }
        }

        $page->update($data);

        if ($oldImage && Storage::disk('public')->exists($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return $page->fresh('author');
    }

    public function publishPage(Page $page): Page
    {
        $page->update([
            'status' => 'published',
            'published_at' => $page->published_at ?? now(),
        ]);

        return $page->fresh();
    }

    public function unpublishPage(Page $page): Page
    {
        $page->update([
            'status' => 'draft',
            'published_at' => null,
        ]);

        return $page->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | FAQs
    |--------------------------------------------------------------------------
    */

    public function createFaq(array $data): Faq
    {
        return Faq::create($data);
    }

    public function updateFaq(Faq $faq, array $data): Faq
    {
        $faq->update($data);

        return $faq->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Testimonials
    |--------------------------------------------------------------------------
    */

    public function createTestimonial(array $data): Testimonial
    {
        if (($data['image'] ?? null) instanceof UploadedFile) {
            $data['image'] = $data['image']->store('testimonials', 'public');
        }

        return Testimonial::create($data);
    }

    public function updateTestimonial(
        Testimonial $testimonial,
        array $data
    ): Testimonial {
        $oldImage = null;

        if (array_key_exists('image', $data)) {
            $uploadedImage = $data['image'];

            if ($uploadedImage instanceof UploadedFile) {
                $oldImage = $testimonial->image;
                $data['image'] = $uploadedImage->store('testimonials', 'public');
            } elseif ($uploadedImage === null) {
                $oldImage = $testimonial->image;
            }
        }

        $testimonial->update($data);

        if ($oldImage && Storage::disk('public')->exists($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return $testimonial->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Social Links
    |--------------------------------------------------------------------------
    */

    public function createSocialLink(array $data): SocialLink
    {
        return SocialLink::create($data);
    }

    public function updateSocialLink(
        SocialLink $socialLink,
        array $data
    ): SocialLink {
        $socialLink->update($data);

        return $socialLink->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Settings
    |--------------------------------------------------------------------------
    */

    public function updateSettings(array $settings): void
    {
        DB::transaction(function () use ($settings) {
            foreach ($settings as $item) {
                $setting = Setting::where('group', $item['group'])
                    ->where('key', $item['key'])
                    ->first();

                if (!$setting) {
                    throw ValidationException::withMessages([
                        'settings' => "Setting {$item['key']} does not exist.",
                    ]);
                }

                $this->validateSettingValue($setting, $item['value']);

                $setting->update([
                    'value' => $this->serializeSettingValue(
                        $setting,
                        $item['value']
                    ),
                ]);
            }
        });
    }

    private function validateSettingValue(
        Setting $setting,
        mixed $value
    ): void {
        if ($value === null) {
            return;
        }

        $valid = match ($setting->type) {
            'string', 'text' => is_string($value),
            'integer', 'int' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'boolean', 'bool' => is_bool($value) || in_array($value, [0, 1, '0', '1'], true),
            'json' => is_array($value),
            default => is_string($value) || is_numeric($value),
        };

        if (!$valid) {
            throw ValidationException::withMessages([
                'settings' => "Invalid value for setting {$setting->key}.",
            ]);
        }
    }

    private function serializeSettingValue(
        Setting $setting,
        mixed $value
    ): ?string {
        if ($value === null) {
            return null;
        }

        return match ($setting->type) {
            'json' => json_encode($value, JSON_THROW_ON_ERROR),
            'boolean', 'bool' => in_array($value, [true, 1, '1'], true) ? '1' : '0',
            default => (string) $value,
        };
    }

    public function changeStatus($model, bool $isActive)
    {
        $model->update(['is_active' => $isActive]);

        return $model->fresh();
    }

    public function deleteImageIfUnused(?string $path, string $disk = 'public'): void
    {
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}