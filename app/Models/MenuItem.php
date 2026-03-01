<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'price_currency',
        'picture_url',
        'is_name_ai',
        'is_desc_ai',
        'is_price_ai',
        'is_picture_ai',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'display_order' => 'integer',
            'is_name_ai' => 'boolean',
            'is_desc_ai' => 'boolean',
            'is_price_ai' => 'boolean',
            'is_picture_ai' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }
}
