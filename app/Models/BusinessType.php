<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class BusinessType extends Model
{
    protected $fillable = [
        'type_name',
        'logo',
    ];

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }

    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class);
    }

    public function menuItems(): HasManyThrough
    {
        return $this->hasManyThrough(MenuItem::class, MenuCategory::class, 'business_type_id', 'category_id');
    }
}
