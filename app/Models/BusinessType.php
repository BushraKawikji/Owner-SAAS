<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessType extends Model
{
    protected $fillable = [
        'type_name',
        'google_categories',
        'ai_template',
        'ai_template_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'google_categories' => 'array',
            'ai_template' => 'array',
            'ai_template_generated_at' => 'datetime',
        ];
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }
}
