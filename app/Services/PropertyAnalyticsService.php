<?php

namespace App\Services;

use App\Models\Property;
use App\Repositories\PropertyAnalyticsRepository;

class PropertyAnalyticsService
{
    public function __construct(
        private PropertyAnalyticsRepository $repository
    ) {}

    private function normalizeFilters(array $filters): array
    {
        return [
            'from' => $filters['from'] ?? now()->subDays(29)->toDateString(),
            'to' => $filters['to'] ?? now()->toDateString(),
        ];
    }

    public function overview(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);

        return [
            'filters' => $filters,
            'summary' => $this->repository->summary($filters),
            'daily_views' => $this->repository->dailyViews($filters),
        ];
    }

    public function topProperties(array $filters, int $limit = 10)
    {
        $filters = $this->normalizeFilters($filters);

        return [
            'filters' => $filters,
            'properties' => $this->repository->topProperties(
                $filters,
                min(max($limit, 1), 100)
            ),
        ];
    }

    public function propertyDetails(Property $property, array $filters): array
    {
        $filters = $this->normalizeFilters($filters);

        return [
            'filters' => $filters,
            'analytics' => $this->repository->propertySummary(
                $property,
                $filters
            ),
        ];
    }
}