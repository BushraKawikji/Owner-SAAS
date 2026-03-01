<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCategory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'content_source_id',
        'name',
        'display_order',
        'is_ai_generated',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_ai_generated' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function contentSource(): BelongsTo
    {
        return $this->belongsTo(ContentSource::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'category_id');
    }
}
