<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MenuItem extends Model
{
    protected $fillable = [
        'category_id',
        'name_en',
        'name_ar',
        'description_en',
        'description_ar',
        'price',
        'price_currency',
        'image',
        'display_order',
    ];

    protected $appends = ['picture_url'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    protected function pictureUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (empty($this->image)) {
                return null;
            }

            if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
                return $this->image;
            }

            if (Storage::disk('public')->exists($this->image)) {
                return asset('storage/' . $this->image);
            }

            if (file_exists(public_path('storage/' . $this->image))) {
                return asset('storage/' . $this->image);
            }

            return null;
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }
}
