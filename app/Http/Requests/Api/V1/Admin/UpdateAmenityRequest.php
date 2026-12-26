<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAmenityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('amenity.update') ?? false;
    }

    public function rules(): array
    {
        $amenity = $this->route('amenity');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('amenities', 'name')->ignore($amenity?->id),
            ],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:180',
                Rule::unique('amenities', 'slug')->ignore($amenity?->id),
            ],
            'group' => ['sometimes', 'nullable', 'string', 'max:100'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}