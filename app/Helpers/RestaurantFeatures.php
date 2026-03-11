<?php

namespace App\Helpers;

class RestaurantFeatures
{
    /**
     * Supported attribute keys and their feature definition (label key, icon name).
     * Order here defines display order. Groups merge multiple backend keys into one feature.
     */
    private const FEATURE_MAP = [
        'delivery' => [
            'label' => 'features.delivery',
            'icon'  => 'truck',
            'keys'  => ['delivery'],
        ],
        'dine_in' => [
            'label' => 'features.dine_in',
            'icon'  => 'utensils',
            'keys'  => ['dine_in'],
        ],
        'takeout' => [
            'label' => 'features.take_out',
            'icon'  => 'bag',
            'keys'  => ['takeout', 'takeaway'],
        ],
        'curbside_pickup' => [
            'label' => 'features.curbside_pickup',
            'icon'  => 'car',
            'keys'  => ['curbside_pickup'],
        ],
        'reservable' => [
            'label' => 'features.reservable',
            'icon'  => 'heart-fill',
            'keys'  => ['reservable'],
        ],
        'wheelchair_accessible' => [
            'label' => 'features.wheelchair_accessible',
            'icon'  => 'wheelchair',
            'keys'  => [
                'wheelchair_accessible_entrance',
                'wheelchair_accessible_restroom',
                'wheelchair_accessible_seating',
                'wheelchair_accessible_parking',
                'wheelchair_accessible', // legacy single key from Google Places
            ],
        ],
        'serves_food_drinks' => [
            'label' => 'features.serves_food_drinks',
            'icon'  => 'utensils',
            'keys'  => [
                'serves_breakfast',
                'serves_lunch',
                'serves_dinner',
                'serves_brunch',
                'serves_dessert',
                'serves_coffee',
            ],
        ],
        'serves_vegetarian_food' => [
            'label' => 'features.vegetarian_options',
            'icon'  => 'leaf',
            'keys'  => ['serves_vegetarian_food'],
        ],
    ];

    /**
     * Normalize raw backend attributes into a list of display features.
     * Only supported attributes that are truthy are included.
     * No duplicates, no unsupported keys, no raw attribute names shown.
     *
     * @param array<string, mixed>|null $attributes Raw attributes (e.g. from Business->attributes)
     * @return array<int, array{label: string, icon: string}>
     */
    public static function fromAttributes(?array $attributes): array
    {
        if ($attributes === null || $attributes === []) {
            return [];
        }

        $normalized = [];
        foreach ($attributes as $key => $value) {
            $key = is_string($key) ? strtolower(trim($key)) : '';
            if ($key === '') {
                continue;
            }
            $normalized[$key] = self::isTruthy($value);
        }

        $features = [];
        foreach (self::FEATURE_MAP as $featureKey => $config) {
            $matches = false;
            foreach ($config['keys'] as $attrKey) {
                if (!empty($normalized[$attrKey])) {
                    $matches = true;
                    break;
                }
            }
            if ($matches) {
                $features[] = [
                    'label' => $config['label'],
                    'icon'  => $config['icon'],
                ];
            }
        }

        return $features;
    }

    private static function isTruthy(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            $v = strtolower(trim($value));
            return $v !== '' && $v !== 'false' && $v !== '0' && $v !== 'no';
        }
        if (is_numeric($value)) {
            return (float) $value !== 0.0;
        }
        return (bool) $value;
    }
}
