<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiteVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('site_visit.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'lead_id' => [
                'required',
                'integer',
                Rule::exists('leads', 'id')->whereNull('deleted_at'),
            ],

            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->whereNull('deleted_at'),
            ],

            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],

            'scheduled_at' => [
                'required',
                'date',
                'after:now',
            ],

            'meeting_point' => [
                'nullable',
                'string',
                'max:255',
            ],

            'customer_notes' => [
                'nullable',
                'string',
            ],

            'internal_notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}