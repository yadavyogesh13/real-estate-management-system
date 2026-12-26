<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('location.update') ?? false;
    }

    public function rules(): array
    {
        $location = $this->route('location');

        return [
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:locations,id',
                Rule::notIn([$location?->id]),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'slug' => ['sometimes', 'required', 'string', 'max:180'],
            'location_type' => [
                'sometimes',
                'required',
                Rule::in(['country', 'state', 'city', 'area', 'locality']),
            ],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:10'],
            'code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}