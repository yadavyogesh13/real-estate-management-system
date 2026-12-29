<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PropertyImageController extends Controller
{
    /**
     * Display all images belonging to a property.
     */
    public function index(Property $property)
    {
        $images = PropertyImage::where('property_id', $property->id)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->get()
            ->map(function ($image) {
                return [
                    'id' => $image->id,
                    'image_path' => $image->image_path,
                    'image_url' => Storage::disk('public')->url($image->image_path),
                    'image_alt' => $image->image_alt,
                    'image_type' => $image->image_type,
                    'sort_order' => $image->sort_order,
                    'is_primary' => $image->is_primary,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $images,
        ]);
    }

    /**
     * Upload multiple images for a property.
     */
    public function store(Request $request, Property $property)
    {
        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'image_alt' => ['nullable', 'string', 'max:255'],
        ]);

        $uploadedPaths = [];

        try {
            $images = DB::transaction(function () use (
                $request,
                $property,
                $validated,
                &$uploadedPaths
            ) {
                $lastSortOrder = (int) PropertyImage::where(
                    'property_id',
                    $property->id
                )->max('sort_order');

                $hasPrimary = PropertyImage::where(
                    'property_id',
                    $property->id
                )->where('is_primary', true)->exists();

                $createdImages = [];

                foreach ($validated['images'] as $index => $file) {
                    $path = $file->store(
                        "properties/{$property->id}",
                        'public'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Unable to store an uploaded image.'
                        );
                    }

                    $uploadedPaths[] = $path;

                    $makePrimary = !$hasPrimary && $index === 0;

                    $image = PropertyImage::create([
                        'property_id' => $property->id,
                        'image_path' => $path,
                        'image_alt' => $validated['image_alt'] ?? $property->title,
                        'image_type' => 'gallery',
                        'sort_order' => ++$lastSortOrder,
                        'is_primary' => $makePrimary,
                    ]);

                    if ($makePrimary) {
                        $hasPrimary = true;
                    }

                    $createdImages[] = $image;
                }

                return $createdImages;
            });

            return response()->json([
                'success' => true,
                'message' => 'Property images uploaded successfully.',
                'data' => collect($images)->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'image_url' => Storage::disk('public')->url(
                            $image->image_path
                        ),
                        'image_alt' => $image->image_alt,
                        'sort_order' => $image->sort_order,
                        'is_primary' => $image->is_primary,
                    ];
                }),
            ], 201);

        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to upload property images.',
            ], 500);
        }
    }

    /**
     * Set an image as the property's primary image.
     */
    public function setPrimary(Property $property, PropertyImage $image)
    {
        if ($image->property_id !== $property->id) {
            return response()->json([
                'success' => false,
                'message' => 'Image does not belong to this property.',
            ], 404);
        }

        DB::transaction(function () use ($property, $image) {
            PropertyImage::where('property_id', $property->id)
                ->update(['is_primary' => false]);

            $image->update(['is_primary' => true]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Primary image updated successfully.',
        ]);
    }

    /**
     * Delete a property image.
     */
    public function destroy(Property $property, PropertyImage $image)
    {
        if ($image->property_id !== $property->id) {
            return response()->json([
                'success' => false,
                'message' => 'Image does not belong to this property.',
            ], 404);
        }

        $path = $image->image_path;

        DB::transaction(function () use ($property, $image) {
            $wasPrimary = $image->is_primary;

            $image->delete();

            if ($wasPrimary) {
                $nextImage = PropertyImage::where(
                    'property_id',
                    $property->id
                )
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                if ($nextImage) {
                    $nextImage->update(['is_primary' => true]);
                }
            }
        });

        Storage::disk('public')->delete($path);

        return response()->json([
            'success' => true,
            'message' => 'Property image deleted successfully.',
        ]);
    }
}
