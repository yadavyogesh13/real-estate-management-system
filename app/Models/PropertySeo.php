<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertySeo extends Model
{
    protected $table = 'property_seo';

    protected $fillable = [
        'property_id',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'og_image',
        'robots',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
