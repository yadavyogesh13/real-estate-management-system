<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSocialLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('social_link.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'platform' => ['sometimes', 'required', 'string', 'max:50'],
            'label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'url' => ['sometimes', 'required', 'url', 'max:500'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}