<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyOwnerSubmission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'owner_name',
        'owner_email',
        'owner_phone',
        'alternate_phone',
        'category_id',
        'location_id',
        'property_title',
        'listing_type',
        'expected_price',
        'price_negotiable',
        'area',
        'area_unit',
        'bedrooms',
        'bathrooms',
        'address',
        'description',
        'images',
        'status',
        'reviewed_by',
        'property_id',
        'reviewed_at',
        'converted_at',
        'rejection_reason',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'expected_price' => 'decimal:2',
            'area' => 'decimal:2',
            'price_negotiable' => 'boolean',
            'images' => 'array',
            'reviewed_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->whereIn('status', ['approved', 'rejected']);
    }
}
