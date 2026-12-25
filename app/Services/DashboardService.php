<?php

namespace App\Services;

use App\Repositories\DashboardRepository;
use Carbon\Carbon;

class DashboardService
{
    public function __construct(
        protected DashboardRepository $repository
    ) {}

    public function overview(array $filters = []): array
    {
        [$dateFrom, $dateTo] = $this->dateRange($filters);

        return [
            'summary' => [
                'properties' => $this->repository->propertyStats(),
                'leads' => $this->repository->leadStats(),
                'site_visits' => $this->repository->siteVisitStats(),
                'enquiries' => $this->repository->enquiryStats(),
            ],

            'charts' => [
                'leads' => $this->repository->dailyCounts(
                    'leads',
                    'created_at',
                    $dateFrom,
                    $dateTo
                ),

                'properties' => $this->repository->dailyCounts(
                    'properties',
                    'created_at',
                    $dateFrom,
                    $dateTo
                ),

                'site_visits' => $this->repository->dailyCounts(
                    'site_visits',
                    'scheduled_at',
                    $dateFrom,
                    $dateTo
                ),
            ],

            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ];
    }

    public function propertyStats(): array
    {
        return $this->repository->propertyStats();
    }

    public function leadStats(): array
    {
        return $this->repository->leadStats();
    }

    public function siteVisitStats(): array
    {
        return $this->repository->siteVisitStats();
    }

    public function enquiryStats(): array
    {
        return $this->repository->enquiryStats();
    }

    public function agentPerformance(): array
    {
        return $this->repository->agentPerformance();
    }

    public function leadReport(array $filters): array
    {
        [$dateFrom, $dateTo] = $this->dateRange($filters);

        return [
            'data' => $this->repository->leadConversionReport(
                $dateFrom,
                $dateTo
            ),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ];
    }

    public function propertyReport(array $filters): array
    {
        [$dateFrom, $dateTo] = $this->dateRange($filters);

        return [
            'data' => $this->repository->propertyListingReport(
                $dateFrom,
                $dateTo
            ),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ];
    }

    public function siteVisitReport(array $filters): array
    {
        [$dateFrom, $dateTo] = $this->dateRange($filters);

        return [
            'data' => $this->repository->siteVisitReport(
                $dateFrom,
                $dateTo
            ),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ];
    }

    private function dateRange(array $filters): array
    {
        $dateFrom = isset($filters['date_from'])
            ? Carbon::parse($filters['date_from'])->toDateString()
            : now()->subDays(29)->toDateString();

        $dateTo = isset($filters['date_to'])
            ? Carbon::parse($filters['date_to'])->toDateString()
            : now()->toDateString();

        return [$dateFrom, $dateTo];
    }
}