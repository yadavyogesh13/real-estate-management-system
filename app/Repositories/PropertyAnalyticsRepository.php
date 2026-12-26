<?php

namespace App\Repositories;

use App\Models\Property;
use App\Models\PropertyView;
use Illuminate\Support\Facades\DB;

class PropertyAnalyticsRepository
{
    private function baseQuery(array $filters)
    {
        $query = PropertyView::query();

        if (!empty($filters['from'])) {
            $query->whereDate('viewed_at', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->whereDate('viewed_at', '<=', $filters['to']);
        }

        return $query;
    }

    public function summary(array $filters): array
    {
        $query = $this->baseQuery($filters);

        return [
            'total_views' => (clone $query)->count(),
            'unique_visitors' => (clone $query)
                ->whereNotNull('visitor_hash')
                ->distinct('visitor_hash')
                ->count('visitor_hash'),
            'logged_in_views' => (clone $query)
                ->whereNotNull('user_id')
                ->count(),
            'anonymous_views' => (clone $query)
                ->whereNull('user_id')
                ->count(),
        ];
    }

    public function dailyViews(array $filters)
    {
        return $this->baseQuery($filters)
            ->selectRaw('DATE(viewed_at) as date, COUNT(*) as total_views')
            ->groupBy(DB::raw('DATE(viewed_at)'))
            ->orderBy('date')
            ->get();
    }

    public function topProperties(array $filters, int $limit = 10)
    {
        return $this->baseQuery($filters)
            ->join('properties', 'properties.id', '=', 'property_views.property_id')
            ->where('properties.status', 'published')
            ->select([
                'properties.id',
                'properties.title',
                'properties.slug',
                'properties.property_code',
            ])
            ->selectRaw('COUNT(property_views.id) as total_views')
            ->groupBy(
                'properties.id',
                'properties.title',
                'properties.slug',
                'properties.property_code'
            )
            ->orderByDesc('total_views')
            ->limit($limit)
            ->get();
    }

    public function propertySummary(Property $property, array $filters): array
    {
        $query = $this->baseQuery($filters)
            ->where('property_id', $property->id);

        return [
            'property_id' => $property->id,
            'property_title' => $property->title,
            'total_views' => (clone $query)->count(),
            'unique_visitors' => (clone $query)
                ->whereNotNull('visitor_hash')
                ->distinct('visitor_hash')
                ->count('visitor_hash'),
            'daily_views' => (clone $query)
                ->selectRaw('DATE(viewed_at) as date, COUNT(*) as total_views')
                ->groupBy(DB::raw('DATE(viewed_at)'))
                ->orderBy('date')
                ->get(),
            'source_breakdown' => (clone $query)
                ->selectRaw('source, COUNT(*) as total_views')
                ->groupBy('source')
                ->orderByDesc('total_views')
                ->get(),
            'device_breakdown' => (clone $query)
                ->selectRaw('device_type, COUNT(*) as total_views')
                ->groupBy('device_type')
                ->orderByDesc('total_views')
                ->get(),
        ];
    }
}