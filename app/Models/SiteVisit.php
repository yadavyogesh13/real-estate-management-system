<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteVisit extends Model
{
    protected $fillable = [
        'lead_id',
        'property_id',
        'assigned_to',
        'created_by',
        'scheduled_at',
        'status',
        'meeting_point',
        'customer_notes',
        'internal_notes',
        'feedback',
        'outcome',
        'cancellation_reason',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    // Lead associated with this visit
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    // Property being visited
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    // Employee assigned to the visit
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // User who created the visit
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Upcoming visits
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->where('scheduled_at', '>=', now())
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->orderBy('scheduled_at');
    }

    // Visits scheduled for today
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('scheduled_at', today());
    }

    // Completed visits
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    // Visits assigned to a particular employee
    public function scopeAssignedTo(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('assigned_to', $userId);
    }
}
