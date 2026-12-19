<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_code' => $this->property_code,

            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,

            'listing_type' => $this->listing_type,
            'transaction_type' => $this->transaction_type,
            'property_condition' => $this->property_condition,

            'price' => (float) $this->price,
            'price_negotiable' => (bool) $this->price_negotiable,
            'maintenance_charge' => $this->maintenance_charge,
            'security_deposit' => $this->security_deposit,

            'area' => (float) $this->area,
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

            'status' => $this->status,
            'is_featured' => (bool) $this->is_featured,
            'views_count' => $this->views_count,

            'published_at' => $this->published_at,

            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category?->id,
                    'name' => $this->category?->name,
                    'slug' => $this->category?->slug,
                ];
            }),

            'location' => $this->whenLoaded('location', function () {
                return [
                    'id' => $this->location?->id,
                    'name' => $this->location?->name,
                    'slug' => $this->location?->slug,
                ];
            }),

            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'image_url' => $image->image_path
                        ? asset('storage/' . $image->image_path)
                        : null,
                    'image_alt' => $image->image_alt,
                    'image_type' => $image->image_type,
                    'sort_order' => $image->sort_order,
                    'is_primary' => (bool) $image->is_primary,
                ]);
            }),

            'amenities' => $this->whenLoaded('amenities', function () {
                return $this->amenities->map(fn ($amenity) => [
                    'id' => $amenity->id,
                    'name' => $amenity->name,
                    'slug' => $amenity->slug,
                    'icon' => $amenity->icon,
                ]);
            }),

            'seo' => $this->whenLoaded('seo', function () {
                return $this->seo ? [
                    'meta_title' => $this->seo->meta_title,
                    'meta_description' => $this->seo->meta_description,
                    'meta_keywords' => $this->seo->meta_keywords,
                    'canonical_url' => $this->seo->canonical_url,
                    'og_image' => $this->seo->og_image,
                    'robots' => $this->seo->robots,
                ] : null;
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
