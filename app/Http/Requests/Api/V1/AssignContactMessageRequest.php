<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('contact_message.assign') ?? false;
    }

    public function rules(): array
    {
        return [
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ];
    }
}