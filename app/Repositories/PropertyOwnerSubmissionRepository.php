<?php

namespace App\Repositories;

use App\Models\PropertyOwnerSubmission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PropertyOwnerSubmissionRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = PropertyOwnerSubmission::with([
            'category',
            'location',
            'reviewer',
            'property',
        ]);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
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

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('owner_name', 'like', "%{$search}%")
                    ->orWhere('owner_phone', 'like', "%{$search}%")
                    ->orWhere('owner_email', 'like', "%{$search}%")
                    ->orWhere('property_title', 'like', "%{$search}%");
            });
        }

        return $query->latest()
            ->paginate(min(max((int) ($filters['per_page'] ?? 15), 1), 100));
    }

    public function findById(int $id): ?PropertyOwnerSubmission
    {
        return PropertyOwnerSubmission::with([
            'category',
            'location',
            'reviewer',
            'property',
        ])->find($id);
    }

    public function create(array $data): PropertyOwnerSubmission
    {
        return PropertyOwnerSubmission::create($data);
    }
}