<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'subject' => $this->subject,
            'message' => $this->message,
            'source' => $this->source,
            'status' => $this->status,
            'reply_message' => $this->reply_message,
            'replied_at' => $this->replied_at,
            'closed_at' => $this->closed_at,

            'assigned_user' => $this->whenLoaded('assignedUser', function () {
                return $this->assignedUser
                    ? [
                        'id' => $this->assignedUser->id,
                        'name' => $this->assignedUser->name,
                    ]
                    : null;
            }),

            'creator' => $this->whenLoaded('creator', function () {
                return $this->creator
                    ? [
                        'id' => $this->creator->id,
                        'name' => $this->creator->name,
                    ]
                    : null;
            }),

            'property' => $this->whenLoaded('property', function () {
                return $this->property
                    ? [
                        'id' => $this->property->id,
                        'title' => $this->property->title,
                        'property_code' => $this->property->property_code,
                    ]
                    : null;
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}