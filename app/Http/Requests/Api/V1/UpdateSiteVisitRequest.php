<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('site_visit.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'meeting_point' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'customer_notes' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'internal_notes' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}