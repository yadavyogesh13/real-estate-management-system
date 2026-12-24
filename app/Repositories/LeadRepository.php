<?php

namespace App\Repositories;

use App\Models\Lead;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class LeadRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Lead::query()->with([
            'assignedTo:id,name,email',
            'creator:id,name',
            'preferredCategory:id,name,slug',
            'preferredLocation:id,name,slug',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (isset($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (isset($filters['preferred_category_id'])) {
            $query->where(
                'preferred_category_id',
                $filters['preferred_category_id']
            );
        }

        if (isset($filters['preferred_location_id'])) {
            $query->where(
                'preferred_location_id',
                $filters['preferred_location_id']
            );
        }

        if (isset($filters['min_budget'])) {
            $query->where(
                'budget_max',
                '>=',
                $filters['min_budget']
            );
        }

        if (isset($filters['max_budget'])) {
            $query->where(
                'budget_min',
                '<=',
                $filters['max_budget']
            );
        }

        if (!empty($filters['follow_up_due'])) {
            $query->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<=', now())
                ->whereNotIn('status', ['converted', 'lost']);
        }

        if (!empty($filters['unassigned'])) {
            $query->whereNull('assigned_to');
        }

        $allowedSortColumns = [
            'created_at',
            'name',
            'next_follow_up_at',
            'last_contacted_at',
            'budget_max',
        ];

        $sortBy = $filters['sort_by'] ?? 'created_at';

        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'created_at';
        }

        $direction = $filters['sort_direction'] ?? 'desc';

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $query->orderBy($sortBy, $direction);

        return $query->paginate(
            min((int) ($filters['per_page'] ?? 15), 100)
        );
    }

    public function findById(int $id): ?Lead
    {
        return Lead::with([
            'assignedTo:id,name,email',
            'creator:id,name',
            'preferredCategory',
            'preferredLocation',
            'activities.performedBy:id,name',
            'properties.category',
            'properties.location',
            'properties.primaryImage',
            'leadProperties',
            'siteVisits',
        ])->find($id);
    }

    public function create(array $data): Lead
    {
        return Lead::create($data);
    }

    public function update(Lead $lead, array $data): bool
    {
        return $lead->update($data);
    }

    public function delete(Lead $lead): bool
    {
        return (bool) $lead->delete();
    }
}
