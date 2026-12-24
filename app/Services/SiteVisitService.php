<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\SiteVisit;
use App\Repositories\SiteVisitRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteVisitService
{
    public function __construct(
        protected SiteVisitRepository $repository,
        protected ActivityLogger $activityLogger
    ) {}

    public function create(array $data, int $userId): SiteVisit
    {
        return DB::transaction(function () use ($data, $userId) {

            $data['created_by'] = $userId;
            $data['status'] = 'scheduled';

            $visit = $this->repository->create($data);

            $this->audit(
                'site_visit.created',
                $visit,
                'A property visit was scheduled.'
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function update(SiteVisit $visit, array $data): SiteVisit
    {
        $this->ensureActive($visit);

        return DB::transaction(function () use ($visit, $data) {

            $this->repository->update($visit, $data);

            $this->audit(
                'site_visit.updated',
                $visit,
                'Property visit details were updated.'
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function assign(SiteVisit $visit, int $userId): SiteVisit
    {
        $this->ensureActive($visit);

        return DB::transaction(function () use ($visit, $userId) {

            $visit->update([
                'assigned_to' => $userId,
            ]);

            $this->audit(
                'site_visit.assigned',
                $visit,
                "Property visit assigned to user ID {$userId}."
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function confirm(SiteVisit $visit): SiteVisit
    {
        $this->ensureStatus($visit, ['scheduled', 'rescheduled']);

        return DB::transaction(function () use ($visit) {

            $visit->update([
                'status' => 'confirmed',
            ]);

            $this->audit(
                'site_visit.confirmed',
                $visit,
                'Property visit was confirmed.'
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function reschedule(
        SiteVisit $visit,
        array $data
    ): SiteVisit {
        $this->ensureStatus($visit, ['scheduled', 'confirmed', 'rescheduled']);

        return DB::transaction(function () use ($visit, $data) {

            $data['status'] = 'rescheduled';

            $visit->update($data);

            $this->audit(
                'site_visit.rescheduled',
                $visit,
                'Property visit was rescheduled.'
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function complete(
        SiteVisit $visit,
        array $data
    ): SiteVisit {
        $this->ensureStatus($visit, ['scheduled', 'confirmed', 'rescheduled']);

        return DB::transaction(function () use ($visit, $data) {

            $data['status'] = 'completed';
            $data['completed_at'] = now();

            $visit->update($data);

            $this->audit(
                'site_visit.completed',
                $visit,
                'Property visit was marked as completed.'
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function markNoShow(SiteVisit $visit): SiteVisit
    {
        $this->ensureStatus($visit, ['scheduled', 'confirmed', 'rescheduled']);

        return DB::transaction(function () use ($visit) {

            $visit->update([
                'status' => 'no_show',
            ]);

            $this->audit(
                'site_visit.no_show',
                $visit,
                'Customer did not attend the scheduled property visit.'
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function cancel(
        SiteVisit $visit,
        string $reason
    ): SiteVisit {
        $this->ensureStatus($visit, ['scheduled', 'confirmed', 'rescheduled']);

        return DB::transaction(function () use ($visit, $reason) {

            $visit->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            $this->audit(
                'site_visit.cancelled',
                $visit,
                'Property visit was cancelled. Reason: ' . $reason
            );

            return $this->repository->findById($visit->id);
        });
    }

    public function getLeadVisits(Lead $lead)
    {
        return SiteVisit::with([
            'property',
            'assignedUser',
            'creator',
        ])
            ->where('lead_id', $lead->id)
            ->orderByDesc('scheduled_at')
            ->paginate(15);
    }

    private function ensureActive(SiteVisit $visit): void
    {
        $this->ensureStatus(
            $visit,
            ['scheduled', 'confirmed', 'rescheduled']
        );
    }

    private function ensureStatus(
        SiteVisit $visit,
        array $allowedStatuses
    ): void {
        if (!in_array($visit->status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => [
                    "This action is not allowed for a visit with status '{$visit->status}'.",
                ],
            ]);
        }
    }

    private function audit(
        string $action,
        SiteVisit $visit,
        string $description
    ): void {
        $this->activityLogger->log(
            action: $action,
            subject: $visit,
            description: $description,
            properties: [
                'site_visit_id' => $visit->id,
                'lead_id' => $visit->lead_id,
                'property_id' => $visit->property_id,
                'status' => $visit->status,
            ],
            request: request()
        );
    }
}