<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentSource extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'source_type',
        'source_url',
        'extraction_status',
        'completeness_flags',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'completeness_flags' => 'array',
            'extracted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class);
    }
}
