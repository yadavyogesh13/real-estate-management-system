<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\LeadService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadPropertyController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Replace the list of properties linked to a lead.
     */
    public function sync(Request $request, int $lead)
    {
        $validated = $request->validate([
            'properties' => [
                'required',
                'array',
                'min:1',
            ],

            'properties.*.property_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('properties', 'id'),
            ],

            'properties.*.is_primary' => [
                'sometimes',
                'boolean',
            ],

            'properties.*.interest_status' => [
                'sometimes',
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
            ],
        ]);

        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        $updated = $this->leadService->syncProperties(
            $record,
            $validated['properties']
        );

        return ApiResponse::success(
            $updated->properties,
            'Lead properties updated successfully.'
        );
    }

    /**
     * Remove one property from a lead.
     */
    public function destroy(
        Request $request,
        int $lead,
        int $property
    ) {
        $record = Lead::find($lead);

        if (!$record) {
            return ApiResponse::error('Lead not found.', 404);
        }

        if (!$record->properties()->whereKey($property)->exists()) {
            return ApiResponse::error(
                'This property is not linked to the lead.',
                404
            );
        }

        $this->leadService->detachProperty($record, $property);

        return ApiResponse::success(
            null,
            'Property removed from lead successfully.'
        );
    }
}
