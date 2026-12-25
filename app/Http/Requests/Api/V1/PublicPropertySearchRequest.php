<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicPropertySearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],

            'listing_type' => [
                'nullable',
                Rule::in(['sale', 'rent', 'lease']),
            ],

            'category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'location_id' => [
                'nullable',
                'integer',
                'exists:locations,id',
            ],

            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],

            'min_price' => ['nullable', 'numeric', 'min:0'],

            'max_price' => [
                'nullable',
                'numeric',
                'gte:min_price',
            ],

            'min_area' => ['nullable', 'numeric', 'min:0'],

            'max_area' => [
                'nullable',
                'numeric',
                'gte:min_area',
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'latest',
                    'price_low_to_high',
                    'price_high_to_low',
                    'area_low_to_high',
                    'area_high_to_low',
                ]),
            ],

            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}