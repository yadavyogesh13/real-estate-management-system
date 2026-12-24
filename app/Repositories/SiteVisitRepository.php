<?php

namespace App\Repositories;

use App\Models\SiteVisit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SiteVisitRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = SiteVisit::query()
            ->with([
                'lead',
                'property.category',
                'property.location',
                'assignedUser',
                'creator',
            ]);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['lead_id'])) {
            $query->where('lead_id', $filters['lead_id']);
        }

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (!empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (!empty($filters['created_by'])) {
            $query->where('created_by', $filters['created_by']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'scheduled_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'scheduled_at',
                '<=',
                $filters['date_to']
            );
        }

        if (!empty($filters['today'])) {
            $query->whereDate('scheduled_at', today());
        }

        if (!empty($filters['upcoming'])) {
            $query->whereIn('status', ['scheduled', 'confirmed'])
                ->where('scheduled_at', '>=', now());
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('lead', function (Builder $leadQuery) use ($search) {
                    $leadQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                })->orWhereHas('property', function (Builder $propertyQuery) use ($search) {
                    $propertyQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('property_code', 'like', "%{$search}%");
                });
            });
        }

        $allowedSorts = [
            'scheduled_at',
            'created_at',
            'status',
        ];

        $sortBy = in_array(
            $filters['sort_by'] ?? '',
            $allowedSorts,
            true
        ) ? $filters['sort_by'] : 'scheduled_at';

        $sortDirection = ($filters['sort_direction'] ?? 'desc') === 'asc'
            ? 'asc'
            : 'desc';

        $query->orderBy($sortBy, $sortDirection);

        $perPage = min(
            max((int) ($filters['per_page'] ?? 15), 1),
            100
        );

        return $query->paginate($perPage);
    }

    public function findById(int $id): ?SiteVisit
    {
        return SiteVisit::with([
            'lead',
            'property.category',
            'property.location',
            'property.primaryImage',
            'assignedUser',
            'creator',
        ])->find($id);
    }

    public function create(array $data): SiteVisit
    {
        return SiteVisit::create($data);
    }

    public function update(SiteVisit $siteVisit, array $data): SiteVisit
    {
        $siteVisit->update($data);

        return $siteVisit->fresh();
    }
}