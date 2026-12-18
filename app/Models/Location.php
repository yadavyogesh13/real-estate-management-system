<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'location_type',
        'pincode',
        'code',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    // Get parent location
    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            Location::class,
            'parent_id'
        );
    }

    // Get immediate child locations
    public function children(): HasMany
    {
        return $this->hasMany(
            Location::class,
            'parent_id'
        )->orderBy('sort_order');
    }

    // Get all nested locations
    public function descendants(): HasMany
    {
        return $this->children()->with('descendants');
    }

    // Get properties in this location
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    // Scope: active locations
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope: parent locations
    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    // Scope: locations by type
    public function scopeOfType($query, string $type)
    {
        return $query->where('location_type', $type);
    }

    // Property owner submissions for this location
    public function ownerSubmissions(): HasMany
    {
        return $this->hasMany(PropertyOwnerSubmission::class);
    }
}
