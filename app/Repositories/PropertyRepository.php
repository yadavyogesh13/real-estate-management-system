<?php

namespace App\Repositories;

use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PropertyRepository
{
    /**
     * Get properties with filters and pagination.
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Property::query()
            ->with([
                'category',
                'location',
                'primaryImage',
                'amenities',
            ]);

        // Search title, property code and address.
        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (!empty($filters['listing_type'])) {
            $query->where('listing_type', $filters['listing_type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['transaction_type'])) {
            $query->where(
                'transaction_type',
                $filters['transaction_type']
            );
        }

        if (!empty($filters['furnishing_status'])) {
            $query->where(
                'furnishing_status',
                $filters['furnishing_status']
            );
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['bedrooms'])) {
            $query->where('bedrooms', $filters['bedrooms']);
        }

        if (!empty($filters['featured'])) {
            $query->where('is_featured', true);
        }

        // Sorting: only allow approved columns and directions.
        $allowedSortColumns = [
            'created_at',
            'price',
            'views_count',
            'area',
            'title',
        ];

        $sortBy = $filters['sort_by'] ?? 'created_at';

        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'created_at';
        }

        $sortDirection = $filters['sort_direction'] ?? 'desc';

        if (!in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = 'desc';
        }

        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate(
            min((int) ($filters['per_page'] ?? 15), 100)
        );
    }

    /**
     * Find property by ID.
     */
    public function findById(int $id): ?Property
    {
        return Property::with([
            'category',
            'location',
            'images',
            'amenities',
            'seo',
            'documents',
        ])->find($id);
    }

    /**
     * Find property by slug.
     */
    public function findBySlug(string $slug): ?Property
    {
        return Property::published()
            ->with([
                'category',
                'location',
                'images',
                'amenities',
                'seo',
            ])
            ->where('slug', $slug)
            ->first();
    }

    /**
     * Create property.
     */
    public function create(array $data): Property
    {
        return Property::create($data);
    }

    /**
     * Update property.
     */
    public function update(Property $property, array $data): bool
    {
        return $property->update($data);
    }

    /**
     * Soft delete property.
     */
    public function delete(Property $property): bool
    {
        return (bool) $property->delete();
    }
}
