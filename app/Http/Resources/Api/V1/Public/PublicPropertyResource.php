<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PublicPropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'property_code' => $this->property_code,

            'description' => $this->description,

            'listing_type' => $this->listing_type,
            'transaction_type' => $this->transaction_type,
            'property_condition' => $this->property_condition,

            'price' => $this->price,
            'price_negotiable' => $this->price_negotiable,

            'maintenance_charge' => $this->maintenance_charge,
            'security_deposit' => $this->security_deposit,

            'area' => $this->area,
            'area_unit' => $this->area_unit,

            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'balconies' => $this->balconies,

            'floor_number' => $this->floor_number,
            'total_floors' => $this->total_floors,

            'furnishing_status' => $this->furnishing_status,
            'parking_spaces' => $this->parking_spaces,
            'facing' => $this->facing,

            'possession_date' => $this->possession_date?->format('Y-m-d'),

            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,

            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),

            'location' => $this->whenLoaded('location', fn () => [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'slug' => $this->location->slug,
                'pincode' => $this->location->pincode,
            ]),

            'primary_image' => $this->whenLoaded('primaryImage', function () {
                return $this->primaryImage
                    ? Storage::disk('public')->url($this->primaryImage->image_path)
                    : null;
            }),

            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => Storage::disk('public')->url($image->image_path),
                    'alt' => $image->image_alt,
                    'type' => $image->image_type,
                    'is_primary' => $image->is_primary,
                ]);
            }),

            'amenities' => $this->whenLoaded('amenities', function () {
                return $this->amenities->map(fn ($amenity) => [
                    'id' => $amenity->id,
                    'name' => $amenity->name,
                    'icon' => $amenity->icon,
                    'group' => $amenity->group,
                ]);
            }),

            'seo' => $this->whenLoaded('seo', fn () => $this->seo ? [
                'meta_title' => $this->seo->meta_title,
                'meta_description' => $this->seo->meta_description,
                'canonical_url' => $this->seo->canonical_url,
                'og_image' => $this->seo->og_image,
                'robots' => $this->seo->robots,
            ] : null),

            'published_at' => $this->published_at,
        ];
    }
}