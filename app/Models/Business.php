<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $fillable = [
        'user_id',
        'google_place_id',
        'name',
        'country',
        'phone_number',
        'website_url',
        'average_rating',
        'total_ratings',
        'operational_status',
        'opening_hours',
        'categories',
        'raw_place_details',
        'retrieved_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'categories' => 'array',
            'raw_place_details' => 'array',
            'average_rating' => 'decimal:2',
            'retrieved_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the business.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
