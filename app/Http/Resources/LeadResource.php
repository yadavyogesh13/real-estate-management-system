<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'alternate_phone' => $this->alternate_phone,

            'source' => $this->source,
            'source_reference' => $this->source_reference,
            'message' => $this->message,

            'status' => $this->status,
            'priority' => $this->priority,

            'budget_min' => $this->budget_min,
            'budget_max' => $this->budget_max,

            'preferred_listing_type' => $this->preferred_listing_type,
            'preferred_category_id' => $this->preferred_category_id,
            'preferred_location_id' => $this->preferred_location_id,
            'preferred_bedrooms' => $this->preferred_bedrooms,
            'preferred_area_min' => $this->preferred_area_min,
            'preferred_area_max' => $this->preferred_area_max,

            'preferred_category' => $this->whenLoaded(
                'preferredCategory',
                fn () => $this->preferredCategory ? [
                    'id' => $this->preferredCategory->id,
                    'name' => $this->preferredCategory->name,
                ] : null
            ),

            'preferred_location' => $this->whenLoaded(
                'preferredLocation',
                fn () => $this->preferredLocation ? [
                    'id' => $this->preferredLocation->id,
                    'name' => $this->preferredLocation->name,
                ] : null
            ),

            'assigned_to' => $this->whenLoaded(
                'assignedTo',
                fn () => $this->assignedTo ? [
                    'id' => $this->assignedTo->id,
                    'name' => $this->assignedTo->name,
                    'email' => $this->assignedTo->email,
                ] : null
            ),

            'created_by' => $this->whenLoaded(
                'creator',
                fn () => $this->creator ? [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ] : null
            ),

            'last_contacted_at' => $this->last_contacted_at,
            'next_follow_up_at' => $this->next_follow_up_at,
            'converted_at' => $this->converted_at,
            'lost_at' => $this->lost_at,
            'lost_reason' => $this->lost_reason,

            'properties' => $this->whenLoaded(
                'properties',
                fn () => $this->properties->map(fn ($property) => [
                    'id' => $property->id,
                    'property_code' => $property->property_code,
                    'title' => $property->title,
                    'price' => $property->price,
                    'slug' => $property->slug,
                    'interest_status' => $property->pivot->interest_status,
                    'is_primary' => (bool) $property->pivot->is_primary,
                    'notes' => $property->pivot->notes,
                ])
            ),

            'activities' => $this->whenLoaded(
                'activities',
                fn () => $this->activities->map(fn ($activity) => [
                    'id' => $activity->id,
                    'activity_type' => $activity->activity_type,
                    'subject' => $activity->subject,
                    'description' => $activity->description,
                    'outcome' => $activity->outcome,
                    'activity_at' => $activity->activity_at,
                    'next_follow_up_at' => $activity->next_follow_up_at,
                    'performed_by' => $activity->performedBy?->name,
                ])
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
