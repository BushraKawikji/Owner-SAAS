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
     * Lightweight details for dropdown preview.
     *
     * @return array{place_id: string, name: ?string, address: ?string, rating: ?float, business_status: ?string, categories: array, photo: ?string}
     */
    public function getDetails(string $placeId): array
    {
        return Cache::remember(
            "place_details:{$placeId}",
            self::DETAILS_CACHE_SECONDS,
            fn() => $this->fetchDetails($placeId)
        );
    }

    /**
     * Comprehensive details for storing a business.
     */
    public function getFullDetails(string $placeId): array
    {
        return Cache::remember(
            "place_full_details:{$placeId}",
            self::DETAILS_CACHE_SECONDS,
            fn() => $this->fetchFullDetails($placeId)
        );
    }

    private function fetchDetails(string $placeId): array
    {
        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $this->apiKey,
            'X-Goog-FieldMask' => 'displayName,formattedAddress,rating,businessStatus,types,photos',
        ])->get("https://places.googleapis.com/v1/places/{$placeId}");

        if ($response->failed()) {
            throw new HttpException(502, $response->json('error.message') ?? 'Details request failed.');
        }

        $data = $response->json();

        return [
            'place_id' => $placeId,
            'name' => $data['displayName']['text'] ?? null,
            'address' => $data['formattedAddress'] ?? null,
            'rating' => $data['rating'] ?? null,
            'business_status' => $data['businessStatus'] ?? null,
            'categories' => $data['types'] ?? [],
            'photo' => $this->resolvePhotoUrl($data['photos'] ?? []),
        ];
    }

    private function fetchFullDetails(string $placeId): array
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
        ])->get("https://places.googleapis.com/v1/places/{$placeId}");

        if ($response->failed()) {
            throw new HttpException(502, $response->json('error.message') ?? 'Full details request failed.');
        }

        $data = $response->json();

        $addressComponents = $data['addressComponents'] ?? [];

        return [
            'place_id' => $placeId,
            'name' => $data['displayName']['text'] ?? null,
            'formatted_address' => $data['formattedAddress'] ?? null,
            'country' => $this->extractAddressComponent($addressComponents, 'country'),
            'city' => $this->extractAddressComponent($addressComponents, 'locality')
                ?? $this->extractAddressComponent($addressComponents, 'administrative_area_level_1'),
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
            'photo' => $this->resolvePhotoUrl($data['photos'] ?? []),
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

    private function parseReviews(array $reviews): array
    {
        return array_map(fn(array $review) => [
            'author_name' => $review['authorAttribution']['displayName'] ?? null,
            'rating' => $review['rating'] ?? null,
            'text' => $review['text']['text'] ?? null,
            'time' => $review['publishTime'] ?? null,
        ], $reviews);
    }

    private function resolvePhotoUrl(array $photos): ?string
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
