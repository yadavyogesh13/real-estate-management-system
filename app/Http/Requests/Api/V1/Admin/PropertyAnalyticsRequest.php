<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class PropertyAnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('property_analytics.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function passedValidation(): void
    {
        $from = $this->date('from');
        $to = $this->date('to');

        if ($from && $to && $from->gt($to)) {
            throw ValidationException::withMessages([
                'to' => ['The end date must be after or equal to the start date.'],
            ]);
        }
    }
}