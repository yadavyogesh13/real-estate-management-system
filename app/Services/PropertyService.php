<?php

namespace App\Services;

use App\Models\Property;
use App\Repositories\PropertyRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyService
{
    public function __construct(
        protected PropertyRepository $repository
    ) {}

    public function create(array $data, int $userId): Property
    {
        return DB::transaction(function () use ($data, $userId) {

            $amenityIds = $data['amenity_ids'] ?? [];
            $seoData = $data['seo'] ?? [];

            unset($data['amenity_ids'], $data['seo']);

            $title = $data['title'];

            $data['slug'] = $this->generateSlug($title);

            $data['user_id'] = $userId;

            $data['property_code'] = 'TEMP-' . Str::uuid();

            if (($data['status'] ?? 'draft') === 'published') {
                $data['published_at'] = now();
            }

            $property = $this->repository->create($data);

            // Replace temporary code with a readable unique code.
            $property->update([
                'property_code' => 'PROP-' . str_pad(
                    (string) $property->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);

            if (!empty($amenityIds)) {
                $property->amenities()->sync($amenityIds);
            }

            if (!empty($seoData)) {
                $property->seo()->create($seoData);
            }

            return $property->fresh([
                'category',
                'location',
                'images',
                'amenities',
                'seo',
            ]);
        });
    }

    public function update(Property $property, array $data): Property
    {
        return DB::transaction(function () use ($property, $data) {

            $amenityIds = $data['amenity_ids'] ?? null;
            $seoData = $data['seo'] ?? null;

            unset($data['amenity_ids'], $data['seo']);

            if (
                isset($data['title']) &&
                $data['title'] !== $property->title
            ) {
                $data['slug'] = $this->generateSlug(
                    $data['title'],
                    $property->id
                );
            }

            if (
                isset($data['status']) &&
                $data['status'] === 'published' &&
                !$property->published_at
            ) {
                $data['published_at'] = now();
            }

            if (
                isset($data['status']) &&
                $data['status'] !== 'published'
            ) {
                $data['published_at'] = null;
            }

            $this->repository->update($property, $data);

            if ($amenityIds !== null) {
                $property->amenities()->sync($amenityIds);
            }

            if ($seoData !== null) {
                $property->seo()->updateOrCreate(
                    ['property_id' => $property->id],
                    $seoData
                );
            }

            return $property->fresh([
                'category',
                'location',
                'images',
                'amenities',
                'seo',
            ]);
        });
    }

    public function delete(Property $property): bool
    {
        return DB::transaction(function () use ($property) {
            return $this->repository->delete($property);
        });
    }

    private function generateSlug(
        string $title,
        ?int $ignoreId = null
    ): string {
        $baseSlug = Str::slug($title);

        $slug = $baseSlug;
        $counter = 1;

        while (
            Property::withTrashed()
                ->where('slug', $slug)
                ->when(
                    $ignoreId,
                    fn ($query) => $query->where('id', '!=', $ignoreId)
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
