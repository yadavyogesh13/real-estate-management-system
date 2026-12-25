<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOwnerSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['nullable', 'email', 'max:150'],
            'owner_phone' => ['required', 'string', 'max:20'],
            'alternate_phone' => ['nullable', 'string', 'max:20'],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],

            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where('is_active', true),
            ],

            'property_title' => ['required', 'string', 'max:255'],

            'listing_type' => [
                'required',
                Rule::in(['sale', 'rent', 'lease']),
            ],

            'expected_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'price_negotiable' => ['sometimes', 'boolean'],

            'area' => ['nullable', 'numeric', 'gt:0', 'max:999999999.99'],
            'area_unit' => [
                'sometimes',
                Rule::in(['sqft', 'sqm', 'sqyd', 'acre']),
            ],

            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:100'],

            'address' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:20000'],

            'images' => ['sometimes', 'array', 'max:10'],
            'images.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }
}