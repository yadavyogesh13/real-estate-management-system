<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('setting.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'settings' => ['required', 'array', 'min:1'],

            'settings.*.group' => [
                'required',
                'string',
                'max:100',
            ],

            'settings.*.key' => [
                'required',
                'string',
                'max:150',
                // 'exists:settings,key',
            ],

            'settings.*.value' => [
                'present',
                'nullable',
            ],
        ];
    }
}