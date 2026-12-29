<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],

            // Optional property association.
            // Only published, non-deleted properties are accepted.
            'property_id' => [
                'nullable',
                'integer',
                Rule::exists('properties', 'id')
                    ->where(function ($query) {
                        $query->where('status', 'published')
                            ->whereNull('deleted_at');
                    }),
            ],

            'source' => [
                'sometimes',
                Rule::in(['website', 'whatsapp', 'facebook', 'instagram', 'google', 'referral', 'phone', 'other']),
            ],
        ];
    }
}