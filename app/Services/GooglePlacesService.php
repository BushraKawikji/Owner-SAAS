<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class GooglePlacesService
{
    private const THROTTLE_MS = 150;

    private const MAX_SUGGESTIONS = 8;

    private const DETAILS_CACHE_SECONDS = 300;

    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = (string) config('services.google.places_key');
    }

    /**
     * @return list<array{place_id: string}>
     */
    public function autocomplete(string $query, string $userKey): array
    {
        $this->enforceThrottle($userKey);

        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $this->apiKey,
        ])->post('https://places.googleapis.com/v1/places:autocomplete', [
            'input' => $query,
            'includedPrimaryTypes' => [
                'restaurant',
                'cafe',
                'bakery',
                'meal_takeaway',
                'meal_delivery',
            ],
        ]);

        if ($response->failed()) {
            throw new HttpException(502, $response->json('error.message') ?? 'Autocomplete request failed.');
        }

        $suggestions = $response->json('suggestions') ?? [];

        $placeIds = [];

        foreach ($suggestions as $suggestion) {
            $id = $suggestion['placePrediction']['placeId'] ?? null;

            if ($id === null) {
                continue;
            }

            $placeIds[] = ['place_id' => $id];

            if (count($placeIds) >= self::MAX_SUGGESTIONS) {
                break;
            }
        }

        return $placeIds;
    }

    /**
     * Lightweight details for dropdown preview (bilingual).
     *
     * @return array{place_id: string, name_en: ?string, name_ar: ?string, address_en: ?string, address_ar: ?string, rating: ?float, business_status: ?string, categories_en: array, categories_ar: array, photo: ?string}
     */
    public function getDetails(string $placeId): array
    {
        return Cache::remember(
            "place_details:{$placeId}",
            self::DETAILS_CACHE_SECONDS,
            fn () => $this->fetchDetailsBilingual($placeId)
        );
    }

    /**
     * Comprehensive details for storing a business (bilingual: _en and _ar for all text fields).
     *
     * @return array<string, mixed>
     */
    public function getFullDetails(string $placeId): array
    {
        return Cache::remember(
            "place_full_details:{$placeId}",
            self::DETAILS_CACHE_SECONDS,
            fn () => $this->fetchFullDetailsBilingual($placeId)
        );
    }

    /**
     * @return array{place_id: string, name_en: ?string, name_ar: ?string, address_en: ?string, address_ar: ?string, rating: ?float, business_status: ?string, categories_en: array, categories_ar: array, photo: ?string}
     */
    private function fetchDetailsBilingual(string $placeId): array
    {
        $en = $this->fetchDetailsWithLanguage($placeId, 'en');
        $ar = $this->fetchDetailsWithLanguage($placeId, 'ar');

        return [
            'place_id' => $placeId,
            'name_en' => $en['name'] ?? null,
            'name_ar' => $ar['name'] ?? null,
            'name' => $en['name'] ?? $ar['name'] ?? null,
            'address_en' => $en['address'] ?? null,
            'address_ar' => $ar['address'] ?? null,
            'address' => $en['address'] ?? $ar['address'] ?? null,
            'rating' => $en['rating'] ?? $ar['rating'] ?? null,
            'business_status' => $en['business_status'] ?? $ar['business_status'] ?? null,
            'categories_en' => $en['categories'] ?? [],
            'categories_ar' => $ar['categories'] ?? [],
            'categories' => $en['categories'] ?? [],
            'photo' => $en['photo'] ?? $ar['photo'] ?? null,
        ];
    }

    /**
     * @return array{name: ?string, address: ?string, rating: ?float, business_status: ?string, categories: array, photo: ?string}
     */
    private function fetchDetailsWithLanguage(string $placeId, string $languageCode): array
    {
        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $this->apiKey,
            'X-Goog-FieldMask' => 'displayName,formattedAddress,rating,businessStatus,types,photos',
        ])->get("https://places.googleapis.com/v1/places/{$placeId}", [
            'languageCode' => $languageCode,
        ]);

        if ($response->failed()) {
            return [
                'name' => null,
                'address' => null,
                'rating' => null,
                'business_status' => null,
                'categories' => [],
                'photo' => null,
            ];
        }

        $data = $response->json();

        return [
            'name' => $data['displayName']['text'] ?? null,
            'address' => $data['formattedAddress'] ?? null,
            'rating' => $data['rating'] ?? null,
            'business_status' => $data['businessStatus'] ?? null,
            'categories' => $data['types'] ?? [],
            'photo' => $this->resolvePhotoUrl($data['photos'] ?? [], $placeId),
        ];
    }

    /**
     * Fetches full details in both languages and merges into _en / _ar keys.
     *
     * @return array<string, mixed>
     */
    private function fetchFullDetailsBilingual(string $placeId): array
    {
        $en = $this->fetchFullDetailsWithLanguage($placeId, 'en');
        $ar = $this->fetchFullDetailsWithLanguage($placeId, 'ar');

        $addressComponentsEn = $en['address_components'] ?? [];
        $addressComponentsAr = $ar['address_components'] ?? [];

        $reviewsEn = $en['reviews'] ?? [];
        $reviewsAr = $ar['reviews'] ?? [];
        $reviews = $this->mergeReviewsBilingual($reviewsEn, $reviewsAr);

        $categoriesEn = $en['categories'] ?? [];
        $categoriesAr = $ar['categories'] ?? [];

        return [
            'place_id' => $placeId,
            'name_en' => $en['name'] ?? null,
            'name_ar' => $ar['name'] ?? null,
            'country_en' => $this->extractAddressComponent($addressComponentsEn, 'country'),
            'country_ar' => $this->extractAddressComponent($addressComponentsAr, 'country'),
            'city_en' => $this->extractAddressComponent($addressComponentsEn, 'locality')
                ?? $this->extractAddressComponent($addressComponentsEn, 'administrative_area_level_1'),
            'city_ar' => $this->extractAddressComponent($addressComponentsAr, 'locality')
                ?? $this->extractAddressComponent($addressComponentsAr, 'administrative_area_level_1'),
            'address_en' => $en['formatted_address'] ?? null,
            'address_ar' => $ar['formatted_address'] ?? null,
            'latitude' => $en['latitude'] ?? $ar['latitude'] ?? null,
            'longitude' => $en['longitude'] ?? $ar['longitude'] ?? null,
            'phone_number' => $en['phone_number'] ?? $ar['phone_number'] ?? null,
            'website_url' => $en['website_url'] ?? $ar['website_url'] ?? null,
            'average_rating' => $en['average_rating'] ?? $ar['average_rating'] ?? null,
            'total_ratings' => $en['total_ratings'] ?? $ar['total_ratings'] ?? null,
            'opening_hours' => $en['opening_hours'] ?? $ar['opening_hours'] ?? null,
            'operational_status' => $en['operational_status'] ?? $ar['operational_status'] ?? null,
            'primary_category_en' => $categoriesEn[0] ?? null,
            'primary_category_ar' => $categoriesAr[0] ?? null,
            'secondary_category_en' => $categoriesEn[1] ?? null,
            'secondary_category_ar' => $categoriesAr[1] ?? null,
            'attributes_en' => $en['attributes'] ?? null,
            'attributes_ar' => $ar['attributes'] ?? null,
            'reviews' => $reviews,
            'photo' => $en['photo'] ?? $ar['photo'] ?? null,
        ];
    }

    /**
     * @return array<int, array{author_name: ?string, review_text: ?string, rating: ?int}>
     */
    private function mergeReviewsBilingual(array $reviewsEn, array $reviewsAr): array
    {
        $merged = [];
        $maxCount = max(count($reviewsEn), count($reviewsAr));

        for ($i = 0; $i < $maxCount; $i++) {
            $merged[] = [
                'author_name' => $reviewsEn[$i]['author_name'] ?? $reviewsAr[$i]['author_name'] ?? null,
                'review_text' => $reviewsEn[$i]['text'] ?? $reviewsAr[$i]['text'] ?? null,
                'rating' => $reviewsEn[$i]['rating'] ?? $reviewsAr[$i]['rating'] ?? null,
            ];
        }

        return $merged;
    }

    /**
     * @return array{name: ?string, formatted_address: ?string, address_components: array, latitude: ?float, longitude: ?float, phone_number: ?string, website_url: ?string, average_rating: ?float, total_ratings: ?int, opening_hours: ?array, operational_status: ?string, categories: array, reviews: array, attributes: ?array, photo: ?string}
     */
    private function fetchFullDetailsWithLanguage(string $placeId, string $languageCode): array
    {
        $fieldMask = implode(',', [
            'displayName',
            'formattedAddress',
            'addressComponents',
            'location',
            'internationalPhoneNumber',
            'websiteUri',
            'rating',
            'userRatingCount',
            'regularOpeningHours',
            'businessStatus',
            'types',
            'reviews',
            'photos',
        ]);

        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $this->apiKey,
            'X-Goog-FieldMask' => $fieldMask,
        ])->get("https://places.googleapis.com/v1/places/{$placeId}", [
            'languageCode' => $languageCode,
        ]);

        if ($response->failed()) {
            return [
                'name' => null,
                'formatted_address' => null,
                'address_components' => [],
                'latitude' => null,
                'longitude' => null,
                'phone_number' => null,
                'website_url' => null,
                'average_rating' => null,
                'total_ratings' => null,
                'opening_hours' => null,
                'operational_status' => null,
                'categories' => [],
                'reviews' => [],
                'attributes' => null,
                'photo' => null,
            ];
        }

        $data = $response->json();

        return [
            'name' => $data['displayName']['text'] ?? null,
            'formatted_address' => $data['formattedAddress'] ?? null,
            'address_components' => $data['addressComponents'] ?? [],
            'latitude' => $data['location']['latitude'] ?? null,
            'longitude' => $data['location']['longitude'] ?? null,
            'phone_number' => $data['internationalPhoneNumber'] ?? null,
            'website_url' => $data['websiteUri'] ?? null,
            'average_rating' => $data['rating'] ?? null,
            'total_ratings' => $data['userRatingCount'] ?? null,
            'opening_hours' => $data['regularOpeningHours']['weekdayDescriptions'] ?? null,
            'operational_status' => $data['businessStatus'] ?? null,
            'categories' => $data['types'] ?? [],
            'reviews' => $this->parseReviews($data['reviews'] ?? []),
            'attributes' => null,
            'photo' => $this->resolvePhotoUrl($data['photos'] ?? [], $placeId),
        ];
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
     * @return list<array{author_name: ?string, rating: ?int, text: ?string, time: ?string}>
     */
    private function parseReviews(array $reviews): array
    {
        return array_map(fn (array $review) => [
            'author_name' => $review['authorAttribution']['displayName'] ?? null,
            'rating' => isset($review['rating']) ? (int) $review['rating'] : null,
            'text' => $review['text']['text'] ?? null,
            'time' => $review['publishTime'] ?? null,
        ], $reviews);
    }

    private function resolvePhotoUrl(array $photos, string $placeId = ''): ?string
    {
        if (empty($photos)) {
            return null;
        }

        $photoName = $photos[0]['name'];

        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $this->apiKey,
        ])->get("https://places.googleapis.com/v1/{$photoName}/media", [
            'maxWidthPx' => 400,
            'skipHttpRedirect' => 'true',
        ]);

        return $response->ok() ? $response->json('photoUri') : null;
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
