<?php

namespace App\Helpers;

class RestaurantFeatures
{
    /**
     * Supported attribute keys and their feature definition (label key, icon name).
     * Order here defines display order. Groups merge multiple backend keys into one feature.
     */
    private const FEATURE_MAP = [
        'outdoor_seating' => [
            'label' => 'features.outdoor_seating',
            'icon'  => 'outdoor-seating',
            'keys'  => ['outdoor_seating'],
        ],
        'serves_vegetarian_food' => [
            'label' => 'features.vegetarian_options',
            'icon'  => 'vegan',
            'keys'  => ['serves_vegetarian_food'],
        ],
        'dine_in' => [
            'label' => 'features.dine_in',
            'icon'  => 'dine-in',
            'keys'  => ['dine_in'],
        ],
        'takeout' => [
            'label' => 'features.take_out',
            'icon'  => 'takeout-takeaway',
            'keys'  => ['takeout', 'takeaway'],
        ],
        'delivery' => [
            'label' => 'features.delivery',
            'icon'  => 'delivery',
            'keys'  => ['delivery'],
        ],
        'curbside_pickup' => [
            'label' => 'features.curbside_pickup',
            'icon'  => 'curbside-pickup',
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
                'wheelchair_accessible',
            ],
        ],
        'has_wifi' => [
            'label' => 'features.has_wifi',
            'icon'  => 'has-wifi',
            'keys'  => ['has_wifi'],
        ],
        'catering' => [
            'label' => 'features.catering',
            'icon'  => 'catering',
            'keys'  => ['catering'],
        ],
        'gluten_free' => [
            'label' => 'features.gluten_free',
            'icon'  => 'gluten-free',
            'keys'  => ['gluten_free', 'gluten_free_options'],
        ],
        'serves_food_drinks' => [
            'label' => 'features.serves_food_drinks',
            'icon'  => 'other',
            'keys'  => [
                'serves_breakfast',
                'serves_lunch',
                'serves_dinner',
                'serves_brunch',
                'serves_dessert',
                'serves_coffee',
            ],
        ],
    ];

    /**
     * Normalize raw backend attributes into a list of display features.
     * Only supported attributes that are truthy are included.
     * No duplicates, no unsupported keys, no raw attribute names shown.
     *
     * Accepts both formats from the backend:
     * - List from BusinessAttributesCast: ['dine_in', 'takeout', 'delivery']
     * - Map: ['dine_in' => true, 'takeout' => true]
     *
     * @param array<int, string>|array<string, mixed>|null $attributes Raw attributes (e.g. from Business->attributes)
     * @return array<int, array{label: string, icon: string}>
     */
    public static function fromAttributes(array|null $attributes): array
    {
        if ($attributes === null || $attributes === []) {
            return [];
        }

        $normalized = self::attributesToMap($attributes);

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

    /**
     * Convert backend attributes to a key => true map.
     * Handles list format (e.g. from BusinessAttributesCast) and map format.
     *
     * @param array<int, string>|array<string, mixed> $attributes
     * @return array<string, bool>
     */
    private static function attributesToMap(array $attributes): array
    {
        $firstKey = array_key_first($attributes);
        if ($firstKey === null) {
            return [];
        }

        $isList = is_int($firstKey);
        $normalized = [];

        if ($isList) {
            foreach ($attributes as $attr) {
                if (is_string($attr) && trim($attr) !== '') {
                    $normalized[strtolower(trim($attr))] = true;
                }
            }
            return $normalized;
        }

        foreach ($attributes as $key => $value) {
            $key = is_string($key) ? strtolower(trim($key)) : '';
            if ($key === '') {
                continue;
            }
            $normalized[$key] = self::isTruthy($value);
        }

        return $normalized;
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
