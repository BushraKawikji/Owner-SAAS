<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Casts business attributes to a list of attribute names (strings).
 * When reading from DB, normalizes old format (key => bool) to new format (list of true keys).
 */
class BusinessAttributesCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array<int, string>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $decoded = is_string($value) ? json_decode($value, true) : $value;
        if (! is_array($decoded)) {
            return [];
        }

        return $this->normalizeToKeys($decoded);
    }

    /**
     * @param  array<int, string>|array<string, mixed>  $value
     * @return array<int, string>|null
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        if (! is_array($value)) {
            return [];
        }

        return $this->normalizeToKeys($value);
    }

    /**
     * Converts attributes to canonical list of keys (strings). Handles both
     * old format (associative key => bool) and already-normalized list.
     *
     * @param  array<int, string>|array<string, mixed>  $data
     * @return array<int, string>
     */
    private function normalizeToKeys(array $data): array
    {
        $firstKey = array_key_first($data);
        if ($firstKey === null) {
            return [];
        }

        if (is_int($firstKey) && array_filter($data, 'is_string') === $data) {
            return array_values($data);
        }

        $keys = [];
        foreach ($data as $key => $value) {
            if ($value === true && is_string($key)) {
                $keys[] = $key;
                continue;
            }
            if (is_array($value)) {
                foreach ($value as $subKey => $subValue) {
                    if ($subValue === true && is_string($subKey)) {
                        $keys[] = $subKey;
                    }
                }
            }
        }

        return array_values($keys);
    }
}
