<?php

namespace App\Http\Requests\Admin;

class UpdatePropertyRequest extends StorePropertyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('property.update') ?? false;
    }
}