<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Business extends Model
{
    protected $fillable = [
        'user_id',
        'business_type_id',
        'google_place_id',
        'business_name',
        'country',
        'city',
        'formatted_address',
        'latitude',
        'longitude',
        'phone_number',
        'website_url',
        'google_rating',
        'total_ratings',
        'operational_status',
        'primary_category',
        'secondary_categories',
        'opening_hours',
        'hs_page_url',
        'hs_lookup_status',
        'logo_url',
        'logo_source',
        'hero_image_url',
        'authority_headline',
        'emotional_sentence',
        'emotional_sentence_source',
    ];

    protected function casts(): array
    {
        return [
            'secondary_categories' => 'array',
            'opening_hours' => 'array',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'google_rating' => 'decimal:1',
            'total_ratings' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function businessType(): BelongsTo
    {
        return $this->belongsTo(BusinessType::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(BusinessReview::class);
    }

    public function contentSources(): HasMany
    {
        return $this->hasMany(ContentSource::class);
    }
}
