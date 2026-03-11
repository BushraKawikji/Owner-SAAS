<?php

namespace App\Models;

use App\Casts\BusinessAttributesCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    protected $fillable = [
        'user_id',
        'business_type_id',
        'google_places_id',
        'name_en',
        'name_ar',
        'country_en',
        'country_ar',
        'city_en',
        'city_ar',
        'address_en',
        'address_ar',
        'latitude',
        'longitude',
        'phone_number',
        'website_url',
        'average_rating',
        'ratings_count',
        'opening_hours',
        'operational_status',
        'primary_category_en',
        'primary_category_ar',
        'secondary_category_en',
        'secondary_category_ar',
        'attributes',
        'hs_link',
        'logo',
        'hero_img',
        'authority_headline_en',
        'authority_headline_ar',
        'emotional_sentence_en',
        'emotional_sentence_ar',
    ];

    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'attributes' => BusinessAttributesCast::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'average_rating' => 'decimal:2',
            'ratings_count' => 'integer',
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
        return $this->hasMany(Review::class);
    }

    public function brandColor(): HasOne
    {
        return $this->hasOne(BrandColor::class);
    }

    public function contentSources(): HasMany
    {
        return $this->hasMany(ContentSource::class);
    }
}
