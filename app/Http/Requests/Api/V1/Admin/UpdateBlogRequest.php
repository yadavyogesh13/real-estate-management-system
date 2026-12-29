<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlogRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $categoryIds = $this->input('category_ids');

        if (
            is_array($categoryIds)
            && count($categoryIds) === 1
            && in_array($categoryIds[0], ['', null], true)
        ) {
            $this->merge(['category_ids' => []]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('blog.update') ?? false;
    }

    public function rules(): array
    {
        $blog = $this->route('blog');

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('blogs', 'slug')->ignore($blog?->id),
            ],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:500'],
            'content' => ['sometimes', 'required', 'string'],
            'featured_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'featured_image_alt' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_featured' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:blog_categories,id'],
            'seo' => ['sometimes', 'nullable', 'array'],
            'seo.meta_title' => ['nullable', 'string', 'max:255'],
            'seo.meta_description' => ['nullable', 'string'],
            'seo.meta_keywords' => ['nullable', 'string'],
            'seo.canonical_url' => ['nullable', 'url', 'max:500'],
            'seo.og_image' => ['nullable', 'string', 'max:500'],
            'seo.robots' => ['nullable', 'string', 'max:50'],
        ];
    }
}