<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlogCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('blog_category.update') ?? false;
    }

    public function rules(): array
    {
        $category = $this->route('blogCategory');

        return [
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:blog_categories,id',
                Rule::notIn([$category?->id]),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:180',
                Rule::unique('blog_categories', 'slug')->ignore($category?->id),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'string', 'max:500'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}