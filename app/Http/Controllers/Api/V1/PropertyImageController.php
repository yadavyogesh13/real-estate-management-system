<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\ActivityLogger;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PropertyImageController extends Controller
{
    /**
     * Upload multiple property images.
     */
    public function store(
        Request $request,
        int $property,
        ActivityLogger $activityLogger
    ) {
        if (!$request->user()->hasPermission('property.update')) {
            return ApiResponse::error(
                'You do not have permission to upload property images.',
                403
            );
        }

        $record = Property::find($property);

        if (!$record) {
            return ApiResponse::error('Property not found.', 404);
        }

        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],

            'images.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'image_type' => [
                'nullable',
                Rule::in([
                    'gallery',
                    'cover',
                    'floor_plan',
                    'exterior',
                    'interior',
                ]),
            ],

            'image_alt' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $uploadedImages = [];

        try {
            DB::transaction(function () use (
                $record,
                $validated,
                $request,
                &$uploadedImages
            ) {
                $isFirstImage = !$record->images()->exists();

                foreach ($validated['images'] as $index => $file) {
                    $path = $file->store(
                        'properties/' . $record->id,
                        'public'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Unable to store property image.'
                        );
                    }

                    $uploadedImages[] = $path;

                    $image = $record->images()->create([
                        'image_path' => $path,
                        'image_alt' => $validated['image_alt'] ?? $record->title,
                        'image_type' => $validated['image_type'] ?? 'gallery',
                        'sort_order' => $record->images()->count(),
                        'is_primary' => $isFirstImage && $index === 0,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($uploadedImages);

            throw $exception;
        }

        $activityLogger->log(
            action: 'property.images_uploaded',
            subject: $record,
            description: 'Property images were uploaded.',
            properties: [
                'image_count' => count($uploadedImages),
            ],
            request: $request
        );

        return ApiResponse::success(
            $record->fresh('images')->images,
            'Property images uploaded successfully.',
            201
        );
    }

    /**
     * Delete one property image.
     */
    public function destroy(
        Request $request,
        int $property,
        int $image,
        ActivityLogger $activityLogger
    ) {
        if (!$request->user()->hasPermission('property.update')) {
            return ApiResponse::error(
                'You do not have permission to delete property images.',
                403
            );
        }

        $record = Property::find($property);

        if (!$record) {
            return ApiResponse::error('Property not found.', 404);
        }

        $propertyImage = $record->images()
            ->whereKey($image)
            ->first();

        if (!$propertyImage) {
            return ApiResponse::error(
                'Property image not found.',
                404
            );
        }

        $path = $propertyImage->image_path;
        $wasPrimary = $propertyImage->is_primary;

        DB::transaction(function () use (
            $propertyImage,
            $record,
            $wasPrimary
        ) {
            $propertyImage->delete();

            if ($wasPrimary) {
                $nextImage = $record->images()
                    ->orderBy('sort_order')
                    ->first();

                if ($nextImage) {
                    $nextImage->update(['is_primary' => true]);
                }
            }
        });

        Storage::disk('public')->delete($path);

        $activityLogger->log(
            action: 'property.image_deleted',
            subject: $record,
            description: 'A property image was deleted.',
            properties: [
                'image_id' => $image,
            ],
            request: $request
        );

        return ApiResponse::success(
            null,
            'Property image deleted successfully.'
        );
    }

    /**
     * Set a property image as primary.
     */
    public function setPrimary(
        Request $request,
        int $property,
        int $image,
        ActivityLogger $activityLogger
    ) {
        if (!$request->user()->hasPermission('property.update')) {
            return ApiResponse::error(
                'You do not have permission to update property images.',
                403
            );
        }

        $record = Property::find($property);

        if (!$record) {
            return ApiResponse::error('Property not found.', 404);
        }

        $propertyImage = $record->images()
            ->whereKey($image)
            ->first();

        if (!$propertyImage) {
            return ApiResponse::error(
                'Property image not found.',
                404
            );
        }

        DB::transaction(function () use ($record, $propertyImage) {
            $record->images()->update([
                'is_primary' => false,
            ]);

            $propertyImage->update([
                'is_primary' => true,
            ]);
        });

        $activityLogger->log(
            action: 'property.primary_image_changed',
            subject: $record,
            description: 'Primary property image was changed.',
            properties: [
                'image_id' => $propertyImage->id,
            ],
            request: $request
        );

        return ApiResponse::success(
            $propertyImage->fresh(),
            'Primary image updated successfully.'
        );
    }
}
