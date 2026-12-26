<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadPropertyController extends Controller
{
    /**
     * Display properties associated with this lead.
     */
    public function index(Lead $lead)
    {
        $properties = $lead->properties()
            ->with('location:id,name')
            ->orderByPivot('is_primary', 'desc')
            ->get()
            ->map(function ($property) {
                return [
                    'id' => $property->id,
                    'title' => $property->title,
                    'property_code' => $property->property_code,
                    'price' => $property->price,
                    'bedrooms' => $property->bedrooms,
                    'location' => $property->location?->name,
                    'pivot' => [
                        'is_primary' => (bool) $property->pivot->is_primary,
                        'interest_status' => $property->pivot->interest_status,
                        'notes' => $property->pivot->notes,
                    ],
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $properties,
        ]);
    }

    /**
     * Return available properties for matching.
     */
    public function options(Lead $lead)
    {
        $linkedPropertyIds = $lead->properties()
            ->pluck('properties.id')
            ->toArray();

        $properties = Property::query()
            ->where('status', 'published')
            ->whereNotIn('id', $linkedPropertyIds)
            ->orderBy('title')
            ->get([
                'id',
                'title',
                'property_code',
                'price',
                'bedrooms',
            ]);

        return response()->json([
            'success' => true,
            'data' => $properties,
        ]);
    }

    /**
     * Replace the lead's property associations.
     */
    public function sync(
        Request $request,
        Lead $lead,
        LeadService $leadService
    ) {
        $validated = $request->validate([
            'properties' => ['required', 'array', 'max:50'],

            'properties.*.property_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('properties', 'id')->whereNull('deleted_at'),
            ],

            'properties.*.is_primary' => [
                'nullable',
                'boolean',
            ],

            'properties.*.interest_status' => [
                'required',
                Rule::in([
                    'interested',
                    'shortlisted',
                    'not_interested',
                    'visited',
                ]),
            ],

            'properties.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $primaryCount = collect($validated['properties'])
            ->filter(fn ($item) => (bool) ($item['is_primary'] ?? false))
            ->count();

        if ($primaryCount > 1) {
            return response()->json([
                'success' => false,
                'message' => 'Only one property can be marked as primary.',
                'errors' => [
                    'properties' => [
                        'Only one property can be primary.',
                    ],
                ],
            ], 422);
        }

        $updatedLead = $leadService->syncProperties(
            $lead,
            $validated['properties']
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead properties updated successfully.',
            'data' => $updatedLead->load('properties'),
        ]);
    }

    /**
     * Remove one property association.
     */
    public function destroy(
        Lead $lead,
        Property $property,
        LeadService $leadService
    ) {
        if (! $lead->properties()->whereKey($property->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This property is not associated with the lead.',
            ], 404);
        }

        $leadService->detachProperty($lead, $property->id);

        return response()->json([
            'success' => true,
            'message' => 'Property removed from this lead successfully.',
        ]);
    }
}