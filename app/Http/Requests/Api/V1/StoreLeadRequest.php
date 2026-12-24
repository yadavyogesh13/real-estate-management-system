<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('lead.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
            ],

            'phone' => [
                'required',
                'string',
                'max:20',
            ],

            'alternate_phone' => [
                'nullable',
                'string',
                'max:20',
            ],

            'source' => [
                'required',
                Rule::in([
                    'website',
                    'whatsapp',
                    'facebook',
                    'instagram',
                    'google',
                    'referral',
                    'walk_in',
                    'phone',
                    'other',
                ]),
            ],

            'source_reference' => [
                'nullable',
                'string',
                'max:255',
            ],

            'message' => [
                'nullable',
                'string',
            ],

            'priority' => [
                'sometimes',
                Rule::in(['low', 'medium', 'high', 'urgent']),
            ],

            'budget_min' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'budget_max' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:budget_min',
            ],

            'preferred_listing_type' => [
                'nullable',
                Rule::in(['sale', 'rent', 'lease']),
            ],

            'preferred_category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'preferred_location_id' => [
                'nullable',
                'integer',
                'exists:locations,id',
            ],

            'preferred_bedrooms' => [
                'nullable',
                'integer',
                'min:0',
                'max:100',
            ],

            'preferred_area_min' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'preferred_area_max' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:preferred_area_min',
            ],
        ];
    }
}
