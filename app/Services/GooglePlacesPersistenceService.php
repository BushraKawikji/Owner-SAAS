<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\DB;

class GooglePlacesPersistenceService
{
    private const MIN_RATING_TO_STORE = 4;
    private const MAX_REVIEWS_PER_LANGUAGE = 3;

    public function __construct(
        private readonly GooglePlacesService $placesService,
        private readonly ReviewSentimentService $sentimentService,
    ) {}

    /**
     * Fetches place details from Google (if not provided), maps to business schema, stores the business,
     * filters reviews (rating >= 4, AI-positive only), keeps top 3, and stores them with reviewer avatars.
     *
     * @param array<string, mixed>|null $details Pre-fetched full details from GooglePlacesService::getFullDetails(); if null, fetched inside.
     */
    public function syncBusinessFromPlaceDetails(int $userId, string $placeId, ?array $details = null): Business
    {
        $details ??= $this->placesService->getFullDetails($placeId);
        $details = $this->normalizeDetailsShape($details, $placeId);

        return DB::transaction(function () use ($userId, $placeId, $details) {
            $business = $this->createBusinessFromDetails($userId, $placeId, $details);
            $this->storeFilteredReviews($business, $details['reviews'] ?? []);

            return $business->fresh(['reviews']);
        });
    }

    /**
     * Ensures details are a flat array with place_id and reviews. If the service returns nested shape (e.g. place.*), flatten for mapping.
     *
     * @param array<string, mixed> $details
     * @return array<string, mixed>
     */
    private function normalizeDetailsShape(array $details, string $placeId): array
    {
        $place = $details['place'] ?? $details['result'] ?? null;
        if (is_array($place)) {
            $reviews = $details['reviews'] ?? null;
            $details = array_merge($place, $details);
            unset($details['place'], $details['result']);
            if ($reviews !== null) {
                $details['reviews'] = $reviews;
            }
        }
        $details['place_id'] = $details['place_id'] ?? $placeId;
        return $details;
    }

    /**
     * Maps GooglePlacesService::getFullDetails() result to businesses table columns and creates the record.
     * Supports both normalized keys (name_en, total_ratings, …) and common API-style fallbacks (rating, userRatingCount).
     */
    private function createBusinessFromDetails(int $userId, string $placeId, array $details): Business
    {
        $payload = [
            'user_id'                => $userId,
            'google_places_id'       => $placeId,
            'name_en'                => $this->stringOrNull($details['name_en'] ?? null),
            'name_ar'                => $this->stringOrNull($details['name_ar'] ?? null),
            'country_en'             => $this->stringOrNull($details['country_en'] ?? null),
            'country_ar'             => $this->stringOrNull($details['country_ar'] ?? null),
            'city_en'                => $this->stringOrNull($details['city_en'] ?? null),
            'city_ar'                => $this->stringOrNull($details['city_ar'] ?? null),
            'address_en'             => $this->stringOrNull($details['address_en'] ?? null),
            'address_ar'            => $this->stringOrNull($details['address_ar'] ?? null),
            'latitude'               => $this->numericOrNull($details['latitude'] ?? null),
            'longitude'              => $this->numericOrNull($details['longitude'] ?? null),
            'phone_number'            => $this->stringOrNull($details['phone_number'] ?? null),
            'website_url'            => $this->stringOrNull($details['website_url'] ?? null),
            'average_rating'         => $this->numericOrNull($details['average_rating'] ?? $details['rating'] ?? null),
            'ratings_count'          => (int) ($details['total_ratings'] ?? $details['userRatingCount'] ?? 0),
            'opening_hours'          => $this->arrayOrNull($details['opening_hours'] ?? null),
            'operational_status'     => $this->stringOrNull($details['operational_status'] ?? $details['businessStatus'] ?? null),
            'primary_category_en'    => $this->stringOrNull($details['primary_category_en'] ?? null),
            'primary_category_ar'    => $this->stringOrNull($details['primary_category_ar'] ?? null),
            'secondary_category_en'  => $this->stringOrNull($details['secondary_category_en'] ?? null),
            'secondary_category_ar' => $this->stringOrNull($details['secondary_category_ar'] ?? null),
            'attributes'             => array_key_exists('attributes', $details)
                ? $this->placesService->normalizeAttributesToKeys($details['attributes'])
                : null,
        ];

        return Business::create($payload);
    }

    private function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        return $s === '' ? null : $s;
    }

    private function numericOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        return is_numeric($value) ? (float) $value : null;
    }

    private function arrayOrNull(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        return is_array($value) ? $value : null;
    }

    /**
     * Stores up to 3 English + 3 Arabic reviews, filtered by rating and sentiment independently per language.
     * Each review row gets a `language` column ('en' or 'ar').
     */
    private function storeFilteredReviews(Business $business, array $reviews): void
    {
        $ratingFiltered = $this->filterByMinRating($reviews);

        $enCandidates = $this->filterBySentimentForLanguage($ratingFiltered, 'en');
        $arCandidates = $this->filterBySentimentForLanguage($ratingFiltered, 'ar');

        $topEn = $this->selectTopReviews($enCandidates, 'en', self::MAX_REVIEWS_PER_LANGUAGE);
        $topAr = $this->selectTopReviews($arCandidates, 'ar', self::MAX_REVIEWS_PER_LANGUAGE);

        foreach ($topEn as $review) {
            $this->createReviewRow($business, $review, 'en');
        }

        foreach ($topAr as $review) {
            $this->createReviewRow($business, $review, 'ar');
        }
    }

    private function createReviewRow(Business $business, array $review, string $language): void
    {
        $textKey = "review_text_{$language}";
        $photoUri = $review['author_photo_uri'] ?? null;

        $business->reviews()->create([
            'author_name'         => $review['author_name'] ?? null,
            'review_text'         => trim((string) ($review[$textKey] ?? '')),
            'language'            => $language,
            'rating'              => $review['rating'] ?? null,
            'reviewer_image_path' => is_string($photoUri) && $photoUri !== '' ? $photoUri : null,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function filterByMinRating(array $reviews): array
    {
        return array_values(array_filter($reviews, function (array $review): bool {
            $rating = isset($review['rating']) ? (int) $review['rating'] : 0;

            return $rating >= self::MIN_RATING_TO_STORE;
        }));
    }

    /**
     * Keeps only reviews that have non-empty text in the given language and pass AI sentiment check.
     *
     * @return array<int, array<string, mixed>>
     */
    private function filterBySentimentForLanguage(array $reviews, string $language): array
    {
        $textKey = "review_text_{$language}";

        return array_values(array_filter($reviews, function (array $review) use ($textKey): bool {
            $text = trim((string) ($review[$textKey] ?? ''));

            return $text !== '' && $this->sentimentService->isPositive($text);
        }));
    }

    /**
     * Ranks by rating (desc) then by text length in the target language (desc), returns up to $limit items.
     *
     * @param array<int, array<string, mixed>> $candidates
     * @return array<int, array<string, mixed>>
     */
    private function selectTopReviews(array $candidates, string $language, int $limit): array
    {
        $textKey = "review_text_{$language}";

        usort($candidates, function (array $a, array $b) use ($textKey): int {
            $ratingA = (int) ($a['rating'] ?? 0);
            $ratingB = (int) ($b['rating'] ?? 0);

            if ($ratingB !== $ratingA) {
                return $ratingB <=> $ratingA;
            }

            return mb_strlen(trim((string) ($b[$textKey] ?? ''))) <=> mb_strlen(trim((string) ($a[$textKey] ?? '')));
        });

        return array_slice($candidates, 0, $limit);
    }
}
