<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('property.create') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],

            'location_id' => [
                'required',
                'integer',
                'exists:locations,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'listing_type' => [
                'required',
                Rule::in(['sale', 'rent', 'lease']),
            ],

            'transaction_type' => [
                'nullable',
                Rule::in(['new', 'resale']),
            ],

            'property_condition' => [
                'nullable',
                Rule::in(['ready_to_move', 'under_construction']),
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'price_negotiable' => [
                'sometimes',
                'boolean',
            ],

            'maintenance_charge' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'security_deposit' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'area' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'area_unit' => [
                'required',
                Rule::in(['sqft', 'sqm', 'acre', 'guntha']),
            ],

            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'balconies' => ['nullable', 'integer', 'min:0', 'max:100'],

            'floor_number' => ['nullable', 'integer', 'min:0'],
            'total_floors' => ['nullable', 'integer', 'min:0'],

            'furnishing_status' => [
                'nullable',
                Rule::in(['furnished', 'semi_furnished', 'unfurnished']),
            ],

            'parking_spaces' => ['nullable', 'integer', 'min:0'],

            'facing' => [
                'nullable',
                Rule::in([
                    'north',
                    'south',
                    'east',
                    'west',
                    'north_east',
                    'north_west',
                    'south_east',
                    'south_west',
                ]),
            ],

            'possession_date' => [
                'nullable',
                'date',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],

            'is_featured' => [
                'sometimes',
                'boolean',
            ],

            'status' => [
                'sometimes',
                Rule::in(['draft', 'published', 'inactive']),
            ],

            'amenity_ids' => [
                'sometimes',
                'array',
            ],

            'amenity_ids.*' => [
                'integer',
                'distinct',
                'exists:amenities,id',
            ],

            'seo.meta_title' => ['nullable', 'string', 'max:255'],
            'seo.meta_description' => ['nullable', 'string'],
            'seo.meta_keywords' => ['nullable', 'string'],
            'seo.canonical_url' => ['nullable', 'url', 'max:500'],
            'seo.og_image' => ['nullable', 'string', 'max:500'],
            'seo.robots' => ['nullable', 'string', 'max:50'],
        ];
    }

}
