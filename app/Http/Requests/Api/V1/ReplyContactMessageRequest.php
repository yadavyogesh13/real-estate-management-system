<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ReplyContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('contact_message.reply') ?? false;
    }

    public function rules(): array
    {
        return [
            'reply_message' => ['required', 'string', 'max:10000'],
        ];
    }
}