<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyOwnerSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'owner' => [
                'name' => $this->owner_name,
                'email' => $this->owner_email,
                'phone' => $this->owner_phone,
                'alternate_phone' => $this->alternate_phone,
            ],

            'property' => [
                'title' => $this->property_title,
                'listing_type' => $this->listing_type,
                'expected_price' => $this->expected_price,
                'price_negotiable' => $this->price_negotiable,
                'area' => $this->area,
                'area_unit' => $this->area_unit,
                'bedrooms' => $this->bedrooms,
                'bathrooms' => $this->bathrooms,
                'address' => $this->address,
                'description' => $this->description,
                'images' => $this->images ?? [],
            ],

            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category?->id,
                    'name' => $this->category?->name,
                ];
            }),

            'location' => $this->whenLoaded('location', function () {
                return [
                    'id' => $this->location?->id,
                    'name' => $this->location?->name,
                ];
            }),

            'status' => $this->status,
            'reviewed_at' => $this->reviewed_at,
            'converted_at' => $this->converted_at,
            'rejection_reason' => $this->rejection_reason,
            'admin_notes' => $this->admin_notes,

            'reviewer' => $this->whenLoaded('reviewer', function () {
                return [
                    'id' => $this->reviewer?->id,
                    'name' => $this->reviewer?->name,
                ];
            }),

            'created_property' => $this->whenLoaded('property', function () {
                return $this->property ? [
                    'id' => $this->property->id,
                    'title' => $this->property->title,
                    'slug' => $this->property->slug,
                    'property_code' => $this->property->property_code,
                    'status' => $this->property->status,
                ] : null;
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}