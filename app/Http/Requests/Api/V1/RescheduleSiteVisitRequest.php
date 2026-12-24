<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleSiteVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('site_visit.reschedule') ?? false;
    }

    public function rules(): array
    {
        return [
            'scheduled_at' => [
                'required',
                'date',
                'after:now',
            ],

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
        ];
    }
}