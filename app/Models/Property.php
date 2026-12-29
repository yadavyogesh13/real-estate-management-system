<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Property extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'location_id',
        'title',
        'slug',
        'property_code',
        'description',
        'listing_type',
        'transaction_type',
        'property_condition',
        'price',
        'price_negotiable',
        'maintenance_charge',
        'security_deposit',
        'area',
        'area_unit',
        'bedrooms',
        'bathrooms',
        'balconies',
        'floor_number',
        'total_floors',
        'furnishing_status',
        'parking_spaces',
        'facing',
        'possession_date',
        'address',
        'latitude',
        'longitude',
        'status',
        'is_featured',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'maintenance_charge' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'area' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',

            'price_negotiable' => 'boolean',
            'is_featured' => 'boolean',

            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'balconies' => 'integer',
            'floor_number' => 'integer',
            'total_floors' => 'integer',
            'parking_spaces' => 'integer',

            'possession_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    // Property creator.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Property category.
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Property location.
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    // Property images.
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)
            ->orderBy('sort_order');
    }

    // Primary image.
    public function primaryImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)
            ->where('is_primary', true);
    }

    // Property documents.
    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    // Property amenities.
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(
            Amenity::class,
            'property_amenity'
        )->withTimestamps();
    }

    // SEO information.
    public function seo(): HasOne
    {
        return $this->hasOne(PropertySeo::class);
    }

    // Published properties.
    public function scopePublished($query)
    {
        return $query->where('status', 'published')->whereNotNull('published_at');
    }

    // Sale properties.
    public function scopeForSale($query)
    {
        return $query->where('listing_type', 'sale');
    }

    // Rental properties.
    public function scopeForRent($query)
    {
        return $query->where('listing_type', 'rent');
    }

    // Featured properties.
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    // Leads interested in this property.
    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(
            Lead::class,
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

    // Direct access to lead-property pivot records.
    public function leadProperties(): HasMany
    {
        return $this->hasMany(LeadProperty::class);
    }

    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }


    public function views()
    {
        return $this->hasMany(PropertyView::class);
    }

    public function activityLogs()
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(PropertyStatusHistory::class)
            ->latest();
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

}
