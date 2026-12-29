<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePropertyRequest;
use App\Http\Requests\Api\V1\UpdatePropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use App\Services\PropertyService;
use App\Repositories\PropertyRepository;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function __construct(
        protected PropertyService $propertyService,
        protected PropertyRepository $propertyRepository,
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * List properties with filters and pagination.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],

            'listing_type' => [
                'nullable',
                Rule::in(['sale', 'rent', 'lease']),
            ],

            'transaction_type' => [
                'nullable',
                Rule::in(['new', 'resale']),
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'draft',
                    'published',
                    'inactive',
                    'sold',
                    'rented',
                ]),
            ],

            'furnishing_status' => [
                'nullable',
                Rule::in([
                    'furnished',
                    'semi_furnished',
                    'unfurnished',
                ]),
            ],

            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'bedrooms' => ['nullable', 'integer', 'min:0'],
            'featured' => ['nullable', 'boolean'],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'created_at',
                    'price',
                    'views_count',
                    'area',
                    'title',
                ]),
            ],

            'sort_direction' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $properties = $this->propertyRepository->paginate($filters);

        return ApiResponse::success([
            'items' => PropertyResource::collection(
                $properties->items()
            ),
            'pagination' => [
                'current_page' => $properties->currentPage(),
                'last_page' => $properties->lastPage(),
                'per_page' => $properties->perPage(),
                'total' => $properties->total(),
            ],
        ], 'Properties retrieved successfully.');
    }

    /**
     * Create property.
     */
    public function store(StorePropertyRequest $request)
    {
        $property = $this->propertyService->create(
            $request->validated(),
            $request->user()->id
        );

        $this->activityLogger->log(
            action: 'property.created',
            subject: $property,
            description: 'A property was created.',
            properties: [
                'property_code' => $property->property_code,
                'title' => $property->title,
                'status' => $property->status,
            ],
            request: $request
        );

        return ApiResponse::success(
            new PropertyResource($property),
            'Property created successfully.',
            201
        );
    }

    /**
     * Get property by ID.
     */
    public function show(int $property)
    {
        $record = $this->propertyRepository->findById($property);

        if (!$record) {
            return ApiResponse::error(
                'Property not found.',
                404
            );
        }

        return ApiResponse::success(
            new PropertyResource($record),
            'Property retrieved successfully.'
        );
    }

    /**
     * Get publicly published property by slug.
     */
    public function showBySlug(string $slug)
    {
        $property = $this->propertyRepository->findBySlug($slug);

        if (!$property) {
            return ApiResponse::error(
                'Property not found.',
                404
            );
        }

        return ApiResponse::success(
            new PropertyResource($property),
            'Property retrieved successfully.'
        );
    }

    /**
     * Update property.
     */
    public function update(
        UpdatePropertyRequest $request,
        int $property
    ) {
        $record = $this->propertyRepository->findById($property);

        if (!$record) {
            return ApiResponse::error(
                'Property not found.',
                404
            );
        }

        $oldValues = $record->only([
            'title',
            'price',
            'status',
            'listing_type',
        ]);

        $updatedProperty = $this->propertyService->update(
            $record,
            $request->validated()
        );

        $this->activityLogger->log(
            action: 'property.updated',
            subject: $updatedProperty,
            description: 'Property details were updated.',
            properties: [
                'old' => $oldValues,
                'new' => $updatedProperty->only([
                    'title',
                    'price',
                    'status',
                    'listing_type',
                ]),
            ],
            request: $request
        );

        return ApiResponse::success(
            new PropertyResource($updatedProperty),
            'Property updated successfully.'
        );
    }

    /**
     * Soft delete property.
     */
    public function destroy(Request $request, int $property)
    {
        if (!$request->user()->hasPermission('property.delete')) {
            return ApiResponse::error(
                'You do not have permission to delete properties.',
                403
            );
        }

        $record = $this->propertyRepository->findById($property);

        if (!$record) {
            return ApiResponse::error(
                'Property not found.',
                404
            );
        }

        $this->activityLogger->log(
            action: 'property.deleted',
            subject: $record,
            description: 'Property was soft deleted.',
            properties: [
                'property_code' => $record->property_code,
                'title' => $record->title,
            ],
            request: $request
        );

        $this->propertyService->delete($record);

        return ApiResponse::success(
            null,
            'Property deleted successfully.'
        );
    }

    /**
     * Change property status.
     */
    public function updateStatus(Request $request, int $property)
    {
        $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'draft',
                    'published',
                    'inactive',
                    'sold',
                    'rented',
                ]),
            ],
        ]);

        if (!$request->user()->hasPermission('property.update')) {
            return ApiResponse::error(
                'You do not have permission to update properties.',
                403
            );
        }

        $record = $this->propertyRepository->findById($property);

        if (!$record) {
            return ApiResponse::error('Property not found.', 404);
        }

        $oldStatus = $record->status;
        $newStatus = $request->input('status');

        $data = ['status' => $newStatus];

        if ($newStatus === 'published' && !$record->published_at) {
            $data['published_at'] = now();
        }

        if ($newStatus !== 'published') {
            $data['published_at'] = null;
        }

        $record->update($data);

        $this->activityLogger->log(
            action: 'property.status_changed',
            subject: $record,
            description: 'Property status was changed.',
            properties: [
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ],
            request: $request
        );

        return ApiResponse::success(
            new PropertyResource(
                $record->fresh([
                    'category',
                    'location',
                    'images',
                    'amenities',
                    'seo',
                ])
            ),
            'Property status updated successfully.'
        );
    }

    /**
     * Get property amenities.
     */
    public function amenities(int $property)
    {
        $record = Property::with('amenities')->find($property);

        if (!$record) {
            return ApiResponse::error('Property not found.', 404);
        }

        return ApiResponse::success(
            $record->amenities,
            'Property amenities retrieved successfully.'
        );
    }

    /**
     * Replace property amenities.
     */
    public function syncAmenities(Request $request, int $property)
    {
        if (!$request->user()->hasPermission('property.update')) {
            return ApiResponse::error(
                'You do not have permission to update properties.',
                403
            );
        }

        $validated = $request->validate([
            'amenity_ids' => ['required', 'array'],
            'amenity_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:amenities,id',
            ],
        ]);

        $record = Property::find($property);

        if (!$record) {
            return ApiResponse::error('Property not found.', 404);
        }

        $record->amenities()->sync($validated['amenity_ids']);

        $this->activityLogger->log(
            action: 'property.amenities_updated',
            subject: $record,
            description: 'Property amenities were updated.',
            properties: [
                'amenity_ids' => $validated['amenity_ids'],
            ],
            request: $request
        );

        return ApiResponse::success(
            $record->fresh('amenities')->amenities,
            'Property amenities updated successfully.'
        );
    }


    /**
     * AJAX: Get enquiries associated with a property.
     */
    public function enquiries(Property $property)
    {
        $enquiries = ContactMessage::query()
            ->where('property_id', $property->id)
            ->latest()
            ->paginate(15);

        $data = $enquiries->getCollection()->map(function ($enquiry) {
            return [
                'id' => $enquiry->id,
                'name' => $enquiry->name,
                'email' => $enquiry->email,
                'phone' => $enquiry->phone,
                'subject' => $enquiry->subject,
                'message' => $enquiry->message,
                'source' => $enquiry->source,
                'status' => $enquiry->status,
                'created_at' => $enquiry->created_at?->format('d M Y, h:i A'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $enquiries->currentPage(),
                'last_page' => $enquiries->lastPage(),
                'per_page' => $enquiries->perPage(),
                'total' => $enquiries->total(),
            ],
        ]);
    }

}
