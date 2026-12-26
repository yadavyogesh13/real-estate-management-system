<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrackPropertyViewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source' => [
                'nullable',
                'string',
                Rule::in([
                    'direct',
                    'website',
                    'google',
                    'social',
                    'whatsapp',
                    'email',
                    'other',
                ]),
            ],
        ];
    }
}