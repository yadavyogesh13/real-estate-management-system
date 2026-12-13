<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Amenity extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'group',
        'icon',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    // Get properties associated with this amenity
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(
            Property::class,
            'property_amenity'
        )->withTimestamps();
    }

    // Scope: active amenities
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope: amenities by group
    public function scopeOfGroup($query, string $group)
    {
        return $query->where('group', $group);
    }
}
