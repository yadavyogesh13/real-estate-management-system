<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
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

    // Get parent category
    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            Category::class,
            'parent_id'
        );
    }

    // Get immediate child categories
    public function children(): HasMany
    {
        return $this->hasMany(
            Category::class,
            'parent_id'
        )->orderBy('sort_order');
    }

    // Get all descendant categories recursively
    public function descendants(): HasMany
    {
        return $this->children()->with('descendants');
    }

    // Get properties under this category
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    // Scope: active categories
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope: parent categories only
    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    // Property owner submissions under this category
    public function ownerSubmissions(): HasMany
    {
        return $this->hasMany(PropertyOwnerSubmission::class);
    }
}
