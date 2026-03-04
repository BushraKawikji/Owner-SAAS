<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandColor extends Model
{
    protected $fillable = [
        'business_id',
        'primary_color',
        'secondary_color',
        'accent_color',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
