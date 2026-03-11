<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Pool;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class GooglePlacesService
{
    private const BASE_URL        = 'https://places.googleapis.com/v1';
    private const MAX_SUGGESTIONS = 5;
    private const THROTTLE_MS     = 150;

    private const FULL_FIELDS = 'displayName,formattedAddress,addressComponents,location,internationalPhoneNumber,websiteUri,rating,userRatingCount,regularOpeningHours,businessStatus,types,reviews,photos,dineIn,takeout,delivery,reservable,servesBreakfast,servesLunch,servesDinner,servesBeer,servesWine,servesVegetarianFood,accessibilityOptions,parkingOptions';
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = (string) config('services.google.places_key');
    }

    // -------------------------------------------------------------------------
    // Public methods
    // -------------------------------------------------------------------------

    public function autocomplete(string $query, string $userKey): array
    {
        // Only call the API on every 2 letters, return last results for odd lengths
        if (strlen($query) < 2 || strlen($query) % 2 !== 0) {
            return Cache::get('places_ac_last:' . $userKey, []);
        }

        $cacheKey = 'places_ac:' . md5($query);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $this->enforceThrottle($userKey);

        $results = Cache::remember($cacheKey, 60, fn() => $this->fetchAutocompleteResults($query, $this->detectLanguage($query)));

        Cache::put('places_ac_last:' . $userKey, $results, 300);

        return $results;
    }

    public function getFullDetails(string $placeId): array
    {
        $cached = Cache::get("place_full_details:{$placeId}");
        if (is_array($cached) && (! empty($cached['name_en']) || ! empty($cached['name_ar']))) {
            $cached['attributes'] = $this->normalizeAttributesToKeys($cached['attributes'] ?? []);

            return $cached;
        }

        $result = $this->fetchFullDetailsBilingual($placeId);
        $hasData = ! empty($result['name_en']) || ! empty($result['name_ar']);
        if ($hasData) {
            Cache::put("place_full_details:{$placeId}", $result, 300);
        }

        return $result;
    }

    // -------------------------------------------------------------------------
    // Private methods
    // -------------------------------------------------------------------------

    private function fetchAutocompleteResults(string $query, string $language): array
    {
        $response = Http::withHeaders([
            'X-Goog-Api-Key'   => $this->apiKey,
            'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.rating,places.photos',
        ])->post(self::BASE_URL . '/places:searchText', [
            'textQuery'           => $query,
            'includedType'        => 'restaurant',
            'pageSize'            => self::MAX_SUGGESTIONS,
            'languageCode'        => $language,
            'locationRestriction' => [
                'rectangle' => [
                    'low'  => ['latitude' => 16.3, 'longitude' => 34.5],
                    'high' => ['latitude' => 32.2, 'longitude' => 55.7],
                ],
            ],
        ]);

        if ($response->failed()) {
            throw new HttpException(502, $response->json('error.message') ?? 'No results found.');
        }

        return array_map(fn($place) => [
            'place_id' => $place['id'],
            'name'     => $place['displayName']['text'] ?? null,
            'address'  => $place['formattedAddress'] ?? null,
            'rating'   => $place['rating'] ?? null,
            'photo'    => $this->buildPhotoUrl($place['photos'][0]['name'] ?? null),
        ], $response->json('places') ?? []);
    }

    private function fetchFullDetailsBilingual(string $placeId): array
    {
        $responses = Http::pool(function (Pool $pool) use ($placeId) {
            $pool->as('en')->withHeaders(['X-Goog-Api-Key' => $this->apiKey, 'X-Goog-FieldMask' => self::FULL_FIELDS])
                ->get(self::BASE_URL . "/places/{$placeId}", ['languageCode' => 'en']);

            $pool->as('ar')->withHeaders(['X-Goog-Api-Key' => $this->apiKey, 'X-Goog-FieldMask' => self::FULL_FIELDS])
                ->get(self::BASE_URL . "/places/{$placeId}", ['languageCode' => 'ar']);
        });

        $en = $responses['en']->successful() ? $responses['en']->json() : [];
        $ar = $responses['ar']->successful() ? $responses['ar']->json() : [];

        if (empty($en) && empty($ar)) {
            $msg = $responses['en']->failed()
                ? ($responses['en']->json('error.message') ?? $responses['en']->body())
                : 'Empty response';
            throw new HttpException(502, 'Could not fetch place details from Google: ' . (is_string($msg) ? $msg : 'Unknown error'));
        }

        $addressEn = $en['addressComponents'] ?? [];
        $addressAr = $ar['addressComponents'] ?? [];

        return [
            'place_id'              => $placeId,
            'name_en'               => $en['displayName']['text'] ?? null,
            'name_ar'               => $ar['displayName']['text'] ?? null,
            'country_en'            => $this->extractAddressComponent($addressEn, 'country'),
            'country_ar'            => $this->extractAddressComponent($addressAr, 'country'),
            'city_en'               => $this->extractAddressComponent($addressEn, 'locality') ?? $this->extractAddressComponent($addressEn, 'administrative_area_level_1'),
            'city_ar'               => $this->extractAddressComponent($addressAr, 'locality') ?? $this->extractAddressComponent($addressAr, 'administrative_area_level_1'),
            'address_en'            => $en['formattedAddress'] ?? null,
            'address_ar'            => $ar['formattedAddress'] ?? null,
            'latitude'              => $en['location']['latitude'] ?? $ar['location']['latitude'] ?? null,
            'longitude'             => $en['location']['longitude'] ?? $ar['location']['longitude'] ?? null,
            'phone_number'          => $en['internationalPhoneNumber'] ?? $ar['internationalPhoneNumber'] ?? null,
            'website_url'           => $en['websiteUri'] ?? $ar['websiteUri'] ?? null,
            'average_rating'        => $en['rating'] ?? $ar['rating'] ?? null,
            'total_ratings'         => $en['userRatingCount'] ?? $ar['userRatingCount'] ?? null,
            'opening_hours'         => $en['regularOpeningHours']['weekdayDescriptions'] ?? $ar['regularOpeningHours']['weekdayDescriptions'] ?? null,
            'operational_status'    => $en['businessStatus'] ?? $ar['businessStatus'] ?? null,
            'primary_category_en'   => $this->firstType($en['types'] ?? []),
            'primary_category_ar'   => $this->firstType($ar['types'] ?? []),
            'secondary_category_en' => $this->remainingTypesAsString($en['types'] ?? []),
            'secondary_category_ar' => $this->remainingTypesAsString($ar['types'] ?? []),
            'reviews'               => $this->mergeReviewsBilingual($en['reviews'] ?? [], $ar['reviews'] ?? []),
            'photo'                 => $this->buildPhotoUrl($en['photos'][0]['name'] ?? $ar['photos'][0]['name'] ?? null),
            'attributes' => $this->attributesAsTrueKeys([
                'dine_in'                     => $en['dineIn'] ?? null,
                'takeout'                     => $en['takeout'] ?? null,
                'delivery'                    => $en['delivery'] ?? null,
                'reservable'                  => $en['reservable'] ?? null,
                'serves_breakfast'            => $en['servesBreakfast'] ?? null,
                'serves_lunch'                => $en['servesLunch'] ?? null,
                'serves_dinner'               => $en['servesDinner'] ?? null,
                'serves_beer'                 => $en['servesBeer'] ?? null,
                'serves_wine'                 => $en['servesWine'] ?? null,
                'serves_vegetarian_food'      => $en['servesVegetarianFood'] ?? null,
                'wheelchair_accessible'       => $en['accessibilityOptions']['wheelchairAccessibleEntrance'] ?? null,
                'parking_options'             => $en['parkingOptions'] ?? null,
            ]),
        ];
    }

    /**
     * Returns attributes in canonical form: list of attribute names (strings).
     * Accepts either old format (associative key => bool) or already-normalized list of strings.
     *
     * @param mixed $attributes Raw from API/cache or already array of strings
     * @return array<int, string>
     */
    public function normalizeAttributesToKeys(mixed $attributes): array
    {
        if (! is_array($attributes)) {
            return [];
        }
        $firstKey = array_key_first($attributes);
        if ($firstKey === null) {
            return [];
        }
        if (is_int($firstKey) && array_filter($attributes, 'is_string') === $attributes) {
            return array_values($attributes);
        }

        return $this->attributesAsTrueKeys($attributes);
    }

    /**
     * Converts attributes map to a list of attribute names where value is true.
     * Nested objects (e.g. parking_options) are flattened: their true keys are added as-is (e.g. freeParkingLot).
     *
     * @param array<string, mixed> $attributes
     * @return array<int, string>
     */
    private function attributesAsTrueKeys(array $attributes): array
    {
        $keys = [];

        foreach ($attributes as $key => $value) {
            if ($value === true) {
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

    // Builds a direct photo URL — no extra HTTP request needed
    private function buildPhotoUrl(?string $photoName): ?string
    {
        if (!$photoName) {
            return null;
        }

        return self::BASE_URL . "/{$photoName}/media?" . http_build_query([
            'maxWidthPx' => 400,
            'key'        => $this->apiKey,
        ]);
    }

    private function mergeReviewsBilingual(array $reviewsEn, array $reviewsAr): array
    {
        $merged = [];

        foreach ($reviewsEn as $i => $review) {
            $authorAttribution = $review['authorAttribution'] ?? [];
            $merged[] = [
                'author_name'       => $authorAttribution['displayName'] ?? null,
                'author_photo_uri'  => $authorAttribution['photoUri'] ?? null,
                'review_text_en'    => $review['text']['text'] ?? null,
                'review_text_ar'    => $reviewsAr[$i]['text']['text'] ?? null,
                'rating'            => isset($review['rating']) ? (int) $review['rating'] : null,
                'time'              => $review['publishTime'] ?? null,
            ];
        }

        return $merged;
    }

    private function extractAddressComponent(array $components, string $type): ?string
    {
        foreach ($components as $component) {
            if (in_array($type, $component['types'] ?? [], true)) {
                return $component['longText'] ?? $component['shortText'] ?? null;
            }
        }

        return null;
    }

    /**
     * Returns the first place type (e.g. restaurant, food) or null.
     *
     * @param array<int, string> $types
     */
    private function firstType(array $types): ?string
    {
        $first = reset($types);

        return $first !== false && is_string($first) ? trim($first) : null;
    }

    /**
     * Returns all types after the first, joined by comma (e.g. "food, point_of_interest, establishment").
     *
     * @param array<int, string> $types
     */
    private function remainingTypesAsString(array $types): ?string
    {
        $remaining = array_slice(array_values($types), 1);
        $filtered = array_filter(array_map(fn ($t) => is_string($t) ? trim($t) : null, $remaining));

        if (empty($filtered)) {
            return null;
        }

        $joined = implode(', ', $filtered);

        return $joined !== '' ? $joined : null;
    }

    // Detects if the query is Arabic or English based on unicode character range
    private function detectLanguage(string $query): string
    {
        return preg_match('/[\x{0600}-\x{06FF}]/u', $query) ? 'ar' : 'en';
    }

    private function enforceThrottle(string $userKey): void
    {
        $key = "places_throttle:{$userKey}";

        if (Cache::has($key)) {
            throw new TooManyRequestsHttpException(message: 'Too many requests. Please slow down.');
        }

        Cache::put($key, true, now()->addMilliseconds(self::THROTTLE_MS));
    }
}
