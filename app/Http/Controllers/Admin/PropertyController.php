<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePropertyRequest;
use App\Http\Requests\Admin\UpdatePropertyRequest;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyStatusHistory;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index()
    {
        return view('admin.properties.index');
    }

    /**
     * AJAX: Property listing, search, filters and pagination.
     */
    public function data(Request $request)
    {
        $query = Property::query()
            ->with(['category', 'location', 'primaryImage']);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('listing_type')) {
            $query->where('listing_type', $request->listing_type);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        $allowedSorts = ['created_at', 'price', 'title'];

        $sort = in_array($request->sort, $allowedSorts, true)
            ? $request->sort
            : 'created_at';

        $direction = $request->direction === 'asc' ? 'asc' : 'desc';

        $properties = $query
            ->orderBy($sort, $direction)
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 100))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $properties->getCollection()->map(
                fn (Property $property) => $this->propertyData($property)
            ),
            'meta' => [
                'current_page' => $properties->currentPage(),
                'last_page' => $properties->lastPage(),
                'per_page' => $properties->perPage(),
                'total' => $properties->total(),
            ],
        ]);
    }

    /**
     * AJAX: Load dropdown options for the form.
     */
    public function options()
    {
        return response()->json([
            'categories' => Category::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),

            'locations' => Location::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),

            'amenities' => Amenity::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * AJAX: Show one property for editing.
     */
    public function show(Property $property)
    {
        $property->load([
            'category',
            'location',
            'amenities',
            'images',
            'seo',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                ...$this->propertyData($property),
                'description' => $property->description,
                'transaction_type' => $property->transaction_type,
                'property_condition' => $property->property_condition,
                'price_negotiable' => (bool) $property->price_negotiable,
                'maintenance_charge' => $property->maintenance_charge,
                'security_deposit' => $property->security_deposit,
                'area' => $property->area,
                'area_unit' => $property->area_unit,
                'bedrooms' => $property->bedrooms,
                'bathrooms' => $property->bathrooms,
                'balconies' => $property->balconies,
                'floor_number' => $property->floor_number,
                'total_floors' => $property->total_floors,
                'furnishing_status' => $property->furnishing_status,
                'parking_spaces' => $property->parking_spaces,
                'facing' => $property->facing,
                'possession_date' => $property->possession_date?->format('Y-m-d'),
                'address' => $property->address,
                'latitude' => $property->latitude,
                'longitude' => $property->longitude,
                'is_featured' => (bool) $property->is_featured,
                'amenity_ids' => $property->amenities->pluck('id'),
                'images' => $property->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => Storage::disk('public')->url($image->image_path),
                    'is_primary' => (bool) $image->is_primary,
                    'alt' => $image->alt,
                ]),
            ],
        ]);
    }

    /**
     * AJAX: Create property.
     */
    public function store(StorePropertyRequest $request)
    {
        $data = $request->validated();

        $property = null;
        $storedFiles = [];

        try {
            DB::transaction(function () use ($data, $request, &$property, &$storedFiles) {
                $property = new Property();

                $property->forceFill($this->propertyAttributes($data, $request));
                $property->user_id = $request->user()->id;
                $property->slug = $this->uniqueSlug($data['title']);
                $property->property_code = $this->generatePropertyCode();
                $property->status = 'draft';
                $property->published_at = null;
                $property->save();

                $property->amenities()->sync($data['amenity_ids'] ?? []);

                $this->saveImages(
                    $property,
                    $request,
                    $storedFiles
                );
            });
        } catch (\Throwable $e) {
            foreach ($storedFiles as $file) {
                Storage::disk('public')->delete($file);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Property created successfully.',
            'data' => $property->fresh(['category', 'location', 'primaryImage']),
        ], 201);
    }

    /**
     * AJAX: Update property.
     */
    public function update(UpdatePropertyRequest $request, Property $property)
    {
        $data = $request->validated();
        $storedFiles = [];

        try {
            DB::transaction(function () use ($data, $request, $property, &$storedFiles) {
                $oldTitle = $property->title;

                $property->forceFill($this->propertyAttributes($data, $request));

                if ($oldTitle !== $data['title']) {
                    $property->slug = $this->uniqueSlug(
                        $data['title'],
                        $property->id
                    );
                }

                $property->save();

                $property->amenities()->sync($data['amenity_ids'] ?? []);

                $this->saveImages($property, $request, $storedFiles);
            });
        } catch (\Throwable $e) {
            foreach ($storedFiles as $file) {
                Storage::disk('public')->delete($file);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Property updated successfully.',
            'data' => $property->fresh(['category', 'location', 'primaryImage']),
        ]);
    }
    
    /**
     * AJAX: Change property status and record history.
     */
    public function updateStatus(Request $request, Property $property){
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'draft',
                    'published',
                    'sold',
                    'rented',
                    'inactive',
                ]),
            ],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = $validated['status'];

        if (
            $status === 'sold' &&
            $property->listing_type !== 'sale'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Only sale properties can be marked as sold.',
            ], 422);
        }

        if (
            $status === 'rented' &&
            !in_array($property->listing_type, ['rent', 'lease'], true)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Only rental or lease properties can be marked as rented.',
            ], 422);
        }

        $previousStatus = $property->status;

        // Avoid creating duplicate history for the same status.
        if ($previousStatus === $status) {
            return response()->json([
                'success' => true,
                'message' => 'Property already has this status.',
                'data' => [
                    'id' => $property->id,
                    'status' => $property->status,
                    'published_at' => $property->published_at,
                ],
            ]);
        }

        DB::transaction(function () use (
            $property,
            $status,
            $previousStatus,
            $validated
        ) {
            $property->status = $status;

            if ($status === 'published' && !$property->published_at) {
                $property->published_at = now();
            }

            $property->save();

            PropertyStatusHistory::create([
                'property_id' => $property->id,
                'previous_status' => $previousStatus,
                'new_status' => $status,
                'changed_by' => auth()->id(),
                'reason' => $validated['reason'] ?? null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Property status updated successfully.',
            'data' => [
                'id' => $property->id,
                'status' => $property->status,
                'published_at' => $property->published_at,
            ],
        ]);
    }

    /**
     * AJAX: Set primary image.
     */
    public function setPrimaryImage(Property $property, PropertyImage $image)
    {
        abort_unless($image->property_id === $property->id, 404);

        DB::transaction(function () use ($property, $image) {
            $property->images()->update(['is_primary' => false]);

            $image->update(['is_primary' => true]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Primary image updated.',
        ]);
    }

    /**
     * AJAX: Delete image.
     */
    public function deleteImage(Property $property, PropertyImage $image)
    {
        abort_unless($image->property_id === $property->id, 404);

        $path = $image->image_path;
        $wasPrimary = $image->is_primary;

        DB::transaction(function () use ($property, $image, $wasPrimary) {
            $image->delete();

            if ($wasPrimary) {
                $nextImage = $property->images()
                    ->orderBy('sort_order')
                    ->first();

                $nextImage?->update(['is_primary' => true]);
            }
        });

        Storage::disk('public')->delete($path);

        return response()->json([
            'success' => true,
            'message' => 'Image deleted successfully.',
        ]);
    }

    /**
     * AJAX: Soft-delete property.
     */
    public function destroy(Property $property)
    {
        $property->delete();

        return response()->json([
            'success' => true,
            'message' => 'Property deleted successfully.',
        ]);
    }

    private function propertyAttributes(array $data, Request $request): array
    {
        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'],
            'location_id' => $data['location_id'],
            'listing_type' => $data['listing_type'],
            'transaction_type' => $data['transaction_type'],
            'property_condition' => $data['property_condition'] ?? null,
            'price' => $data['price'],
            'price_negotiable' => $request->boolean('price_negotiable'),
            'maintenance_charge' => $data['maintenance_charge'] ?? null,
            'security_deposit' => $data['security_deposit'] ?? null,
            'area' => $data['area'] ?? null,
            'area_unit' => $data['area_unit'] ?? 'sqft',
            'bedrooms' => $data['bedrooms'] ?? null,
            'bathrooms' => $data['bathrooms'] ?? null,
            'balconies' => $data['balconies'] ?? null,
            'floor_number' => $data['floor_number'] ?? null,
            'total_floors' => $data['total_floors'] ?? null,
            'furnishing_status' => $data['furnishing_status'] ?? null,
            'parking_spaces' => $data['parking_spaces'] ?? 0,
            'facing' => $data['facing'] ?? null,
            'possession_date' => $data['possession_date'] ?? null,
            'address' => $data['address'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
        ];
    }

    private function saveImages(
        Property $property,
        Request $request,
        array &$storedFiles
    ): void {
        if (!$request->hasFile('images')) {
            return;
        }

        $primaryIndex = $request->input('primary_image_index');
        $existingCount = $property->images()->count();

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store("properties/{$property->id}", 'public');

            $storedFiles[] = $path;

            $property->images()->create([
                'image_path' => $path,
                'alt' => $property->title,
                'type' => 'gallery',
                'sort_order' => $existingCount + $index,
                'is_primary' => $primaryIndex !== null
                    ? (int) $primaryIndex === $index
                    : ($existingCount === 0 && $index === 0),
            ]);
        }
    }

    private function propertyData(Property $property): array
    {
        return [
            'id' => $property->id,
            'title' => $property->title,
            'property_code' => $property->property_code,
            'slug' => $property->slug,
            'category' => $property->category?->name,
            'location' => $property->location?->name,
            'category_id' => $property->category_id,
            'location_id' => $property->location_id,
            'listing_type' => $property->listing_type,
            'price' => $property->price,
            'status' => $property->status,
            'is_featured' => (bool) $property->is_featured,
            'image_url' => $property->primaryImage
                ? Storage::disk('public')->url($property->primaryImage->image_path)
                : null,
            'created_at' => $property->created_at?->format('d M Y'),
        ];
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (
            Property::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }

    private function generatePropertyCode(): string
    {
        do {
            $code = 'PROP-' . strtoupper(Str::random(8));
        } while (Property::where('property_code', $code)->exists());

        return $code;
    }


    /**
     * Update featured property status.
     */
    public function updateFeatured(Request $request, Property $property)
    {
        $validated = $request->validate([
            'is_featured' => ['required', 'boolean'],
        ]);

        $property->update([
            'is_featured' => $validated['is_featured'],
        ]);

        return response()->json([
            'success' => true,
            'message' => $property->is_featured
                ? 'Property marked as featured successfully.'
                : 'Property removed from featured successfully.',
            'data' => [
                'id' => $property->id,
                'is_featured' => (bool) $property->is_featured,
            ],
        ]);
    }


    /**
     * AJAX: Get property status history.
     */
    public function statusHistory(Property $property)
    {
        $histories = $property->statusHistories()
            ->with('changedBy:id,name')
            ->paginate(20);

        $data = $histories->getCollection()->map(function ($history) {
            return [
                'id' => $history->id,
                'previous_status' => $history->previous_status,
                'new_status' => $history->new_status,
                'changed_by' => $history->changedBy?->name ?? 'Deleted user',
                'reason' => $history->reason,
                'created_at' => $history->created_at?->format('d M Y, h:i A'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $histories->currentPage(),
                'last_page' => $histories->lastPage(),
                'total' => $histories->total(),
            ],
        ]);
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