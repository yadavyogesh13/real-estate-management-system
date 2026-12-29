<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lead extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'assigned_to',
        'created_by',
        'name',
        'email',
        'phone',
        'alternate_phone',
        'source',
        'source_reference',
        'message',
        'status',
        'priority',
        'budget_min',
        'budget_max',
        'preferred_listing_type',
        'preferred_category_id',
        'preferred_location_id',
        'preferred_bedrooms',
        'preferred_area_min',
        'preferred_area_max',
        'last_contacted_at',
        'next_follow_up_at',
        'converted_at',
        'lost_at',
        'lost_reason',
    ];

    protected function casts(): array
    {
        return [
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
            'preferred_area_min' => 'decimal:2',
            'preferred_area_max' => 'decimal:2',

            'preferred_bedrooms' => 'integer',

            'last_contacted_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
            'lost_at' => 'datetime',
        ];
    }

    // Assigned sales employee.
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // User who created the lead.
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Customer's preferred category.
    public function preferredCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'preferred_category_id');
    }

    // Customer's preferred location.
    public function preferredLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'preferred_location_id');
    }

    // Activities and interaction history.
    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)
            ->orderByDesc('activity_at');
    }

    // Properties associated with this lead.
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(
            Property::class,
            'lead_properties'
        )
            ->withPivot([
                'id',
                'is_primary',
                'interest_status',
                'notes',
            ])
            ->withTimestamps();
    }

    // Pivot records, when direct access is needed.
    public function leadProperties(): HasMany
    {
        return $this->hasMany(LeadProperty::class);
    }

    // New leads.
    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    // Leads assigned to an employee.
    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    // Leads requiring follow-up.
    public function scopeFollowUpDue($query)
    {
        return $query
            ->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<=', now())
            ->whereNotIn('status', ['converted', 'lost']);
    }

    // Active sales pipeline.
    public function scopeOpen($query)
    {
        return $query->whereNotIn(
            'status',
            ['converted', 'lost']
        );
    }


    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }
}
