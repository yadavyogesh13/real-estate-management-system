<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Repositories\LeadRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadService
{
    public function __construct(
        protected LeadRepository $repository
    ) {}

    /**
     * Create a new lead.
     */
    public function create(array $data, User $user): Lead
    {
        return DB::transaction(function () use ($data, $user) {

            $data['created_by'] = $user->id;
            $data['status'] = 'new';
            $data['priority'] = $data['priority'] ?? 'medium';

            $lead = $this->repository->create($data);

            $this->addSystemActivity(
                $lead,
                $user->id,
                'Lead created',
                'A new lead was created.'
            );

            return $lead->fresh([
                'assignedTo',
                'creator',
                'preferredCategory',
                'preferredLocation',
            ]);
        });
    }

    /**
     * Update lead details.
     */
    public function update(
        Lead $lead,
        array $data,
        User $user
    ): Lead {
        return DB::transaction(function () use ($lead, $data, $user) {

            $oldValues = $lead->only(array_keys($data));

            $this->repository->update($lead, $data);

            $changes = [];

            foreach (array_keys($data) as $field) {
                if ($oldValues[$field] != $lead->fresh()->getAttribute($field)) {
                    $changes[$field] = [
                        'old' => $oldValues[$field],
                        'new' => $lead->fresh()->getAttribute($field),
                    ];
                }
            }

            if (!empty($changes)) {
                $this->addSystemActivity(
                    $lead,
                    $user->id,
                    'Lead updated',
                    'Lead information was updated.',
                    ['changes' => $changes]
                );
            }

            return $lead->fresh([
                'assignedTo',
                'creator',
                'preferredCategory',
                'preferredLocation',
            ]);
        });
    }

    /**
     * Assign lead to an active user.
     */
    public function assign(
        Lead $lead,
        ?User $assignee,
        User $performedBy
    ): Lead {
        return DB::transaction(function () use (
            $lead,
            $assignee,
            $performedBy
        ) {
            $oldAssignee = $lead->assigned_to;

            $lead->update([
                'assigned_to' => $assignee?->id,
            ]);

            $description = $assignee
                ? 'Lead assigned to ' . $assignee->name
                : 'Lead assignment was cleared.';

            $this->addSystemActivity(
                $lead,
                $performedBy->id,
                $assignee ? 'Lead assigned' : 'Lead unassigned',
                $description,
                [
                    'old_assigned_to' => $oldAssignee,
                    'new_assigned_to' => $assignee?->id,
                ]
            );

            return $lead->fresh(['assignedTo']);
        });
    }

    /**
     * Update an ordinary pipeline status.
     */
    public function updateStatus(
        Lead $lead,
        string $status,
        User $user
    ): Lead {
        $allowedStatuses = [
            'new',
            'contacted',
            'qualified',
            'visit_scheduled',
            'negotiation',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => 'Use the dedicated convert or mark-lost endpoint for final statuses.',
            ]);
        }

        if (in_array($lead->status, ['converted', 'lost'], true)) {
            throw ValidationException::withMessages([
                'status' => 'A converted or lost lead cannot be reopened through this endpoint.',
            ]);
        }

        return DB::transaction(function () use ($lead, $status, $user) {

            $oldStatus = $lead->status;

            $lead->update(['status' => $status]);

            $this->addSystemActivity(
                $lead,
                $user->id,
                'Lead status changed',
                "Lead status changed from {$oldStatus} to {$status}.",
                [
                    'old_status' => $oldStatus,
                    'new_status' => $status,
                ]
            );

            return $lead->fresh();
        });
    }

    /**
     * Add call, WhatsApp, email, meeting or note activity.
     */
    public function addActivity(
        Lead $lead,
        array $data,
        User $user
    ): LeadActivity {
        return DB::transaction(function () use ($lead, $data, $user) {

            if (in_array($lead->status, ['converted', 'lost'], true)) {
                throw ValidationException::withMessages([
                    'lead' => 'Activities cannot be added to a closed lead.',
                ]);
            }

            $activity = $lead->activities()->create([
                'performed_by' => $user->id,
                'activity_type' => $data['activity_type'],
                'subject' => $data['subject'] ?? null,
                'description' => $data['description'] ?? null,
                'outcome' => $data['outcome'] ?? null,
                'activity_at' => $data['activity_at'] ?? now(),
                'next_follow_up_at' => $data['next_follow_up_at'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]);

            if (in_array(
                $data['activity_type'],
                ['call', 'whatsapp', 'email', 'meeting'],
                true
            )) {
                $lead->last_contacted_at = $activity->activity_at;
            }

            if (array_key_exists('next_follow_up_at', $data)) {
                $lead->next_follow_up_at = $data['next_follow_up_at'];
            }

            $lead->save();

            return $activity->load('performedBy');
        });
    }

    /**
     * Schedule or clear follow-up.
     */
    public function scheduleFollowUp(
        Lead $lead,
        ?string $date,
        User $user
    ): Lead {
        if (in_array($lead->status, ['converted', 'lost'], true)) {
            throw ValidationException::withMessages([
                'next_follow_up_at' => 'A closed lead cannot have a new follow-up.',
            ]);
        }

        return DB::transaction(function () use ($lead, $date, $user) {

            $lead->update([
                'next_follow_up_at' => $date,
            ]);

            $this->addSystemActivity(
                $lead,
                $user->id,
                $date ? 'Follow-up scheduled' : 'Follow-up cleared',
                $date
                    ? "Next follow-up scheduled for {$date}."
                    : 'The next follow-up was cleared.',
                ['next_follow_up_at' => $date]
            );

            return $lead->fresh();
        });
    }

    /**
     * Convert lead.
     */
    public function convert(Lead $lead, User $user): Lead
    {
        if (in_array($lead->status, ['converted', 'lost'], true)) {
            throw ValidationException::withMessages([
                'lead' => 'This lead is already closed.',
            ]);
        }

        return DB::transaction(function () use ($lead, $user) {

            $lead->update([
                'status' => 'converted',
                'converted_at' => now(),
                'lost_at' => null,
                'lost_reason' => null,
                'next_follow_up_at' => null,
            ]);

            $this->addSystemActivity(
                $lead,
                $user->id,
                'Lead converted',
                'Lead was successfully converted.'
            );

            return $lead->fresh();
        });
    }

    /**
     * Mark lead as lost.
     */
    public function markLost(
        Lead $lead,
        string $reason,
        User $user
    ): Lead {
        if (in_array($lead->status, ['converted', 'lost'], true)) {
            throw ValidationException::withMessages([
                'lead' => 'This lead is already closed.',
            ]);
        }

        return DB::transaction(function () use ($lead, $reason, $user) {

            $lead->update([
                'status' => 'lost',
                'lost_at' => now(),
                'lost_reason' => $reason,
                'next_follow_up_at' => null,
            ]);

            $this->addSystemActivity(
                $lead,
                $user->id,
                'Lead marked lost',
                'Lead was marked as lost.',
                ['lost_reason' => $reason]
            );

            return $lead->fresh();
        });
    }

    /**
     * Sync interested properties.
     */
    public function syncProperties(
        Lead $lead,
        array $properties
    ): Lead {
        $syncData = [];

        foreach ($properties as $item) {
            $syncData[$item['property_id']] = [
                'is_primary' => $item['is_primary'] ?? false,
                'interest_status' => $item['interest_status'] ?? 'interested',
                'notes' => $item['notes'] ?? null,
            ];
        }

        return DB::transaction(function () use ($lead, $syncData) {

            $primaryCount = collect($syncData)
                ->where('is_primary', true)
                ->count();

            if ($primaryCount > 1) {
                throw ValidationException::withMessages([
                    'properties' => 'Only one property can be marked as primary.',
                ]);
            }

            $lead->properties()->sync($syncData);

            return $lead->fresh([
                'properties.category',
                'properties.location',
                'leadProperties',
            ]);
        });
    }

    /**
     * Remove one linked property.
     */
    public function detachProperty(Lead $lead, int $propertyId): void
    {
        $lead->properties()->detach($propertyId);
    }

    private function addSystemActivity(
        Lead $lead,
        int $userId,
        string $subject,
        string $description,
        array $metadata = []
    ): void {
        $lead->activities()->create([
            'performed_by' => $userId,
            'activity_type' => 'system',
            'subject' => $subject,
            'description' => $description,
            'activity_at' => now(),
            'metadata' => $metadata ?: null,
        ]);
    }
}
