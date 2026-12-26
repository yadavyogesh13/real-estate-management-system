<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('property.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],

            'category_id' => ['required', 'exists:categories,id'],
            'location_id' => ['required', 'exists:locations,id'],

            'listing_type' => ['required', 'in:sale,rent,lease'],
            'transaction_type' => ['required', 'in:new,resale'],

            'property_condition' => [
                'nullable',
                'in:ready_to_move,under_construction',
            ],

            'price' => ['required', 'numeric', 'min:0'],
            'price_negotiable' => ['nullable', 'boolean'],

            'maintenance_charge' => ['nullable', 'numeric', 'min:0'],
            'security_deposit' => ['nullable', 'numeric', 'min:0'],

            'area' => ['nullable', 'numeric', 'min:0'],
            'area_unit' => [
                'nullable',
                'in:sqft,sqyd,sqm,acre,hectare',
            ],

            'bedrooms' => ['nullable', 'integer', 'min:0'],
            'bathrooms' => ['nullable', 'integer', 'min:0'],
            'balconies' => ['nullable', 'integer', 'min:0'],

            'floor_number' => ['nullable', 'integer', 'min:0'],
            'total_floors' => ['nullable', 'integer', 'min:0'],

            'furnishing_status' => [
                'nullable',
                'in:unfurnished,semi_furnished,furnished',
            ],

            'parking_spaces' => ['nullable', 'integer', 'min:0'],
            'facing' => ['nullable', 'string', 'max:50'],
            'possession_date' => ['nullable', 'date'],

            'address' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],

            'is_featured' => ['nullable', 'boolean'],

            'amenity_ids' => ['nullable', 'array'],
            'amenity_ids.*' => ['integer', 'distinct', 'exists:amenities,id'],

            'images' => ['nullable', 'array', 'max:15'],
            'images.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'primary_image_index' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ];
    }
}