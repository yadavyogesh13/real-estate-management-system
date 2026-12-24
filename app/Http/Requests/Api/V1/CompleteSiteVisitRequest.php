<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteSiteVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('site_visit.complete') ?? false;
    }

    public function rules(): array
    {
        return [
            'feedback' => [
                'nullable',
                'string',
            ],

            'outcome' => [
                'nullable',
                Rule::in([
                    'interested',
                    'not_interested',
                    'negotiation',
                    'follow_up_required',
                    'other',
                ]),
            ],

            'internal_notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}