<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\DB;

class GooglePlacesPersistenceService
{
    private const MIN_RATING_TO_STORE = 4;
    private const MAX_REVIEWS_TO_STORE = 3;

    public function __construct(
        private readonly GooglePlacesService $placesService,
        private readonly ReviewSentimentService $sentimentService,
        private readonly ImageDownloadService $imageDownloadService,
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
            'attributes'             => $this->arrayOrNull($details['attributes'] ?? null),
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
     * Filters reviews: rating >= 4, AI classifies as positive; then keeps top 3 by rating and text quality; stores with reviewer image path.
     */
    private function storeFilteredReviews(Business $business, array $reviews): void
    {
        $candidates = $this->filterByRatingAndSentiment($reviews);
        $topReviews = $this->selectTopReviews($candidates, self::MAX_REVIEWS_TO_STORE);

        foreach ($topReviews as $index => $review) {
            $reviewerImagePath = null;
            $photoUri = $review['author_photo_uri'] ?? null;
            if (is_string($photoUri) && $photoUri !== '') {
                $reviewerImagePath = $this->imageDownloadService->downloadReviewerAvatar(
                    $photoUri,
                    $business->id,
                    $index
                );
            }

            $business->reviews()->create([
                'author_name'          => $review['author_name'] ?? null,
                'review_text'          => $this->pickReviewText($review),
                'rating'               => $review['rating'] ?? null,
                'reviewer_image_path'   => $reviewerImagePath,
            ]);
        }
    }

    /**
     * Keeps only reviews with rating >= MIN_RATING and AI-classified as positive.
     *
     * @param array<int, array<string, mixed>> $reviews
     * @return array<int, array<string, mixed>>
     */
    private function filterByRatingAndSentiment(array $reviews): array
    {
        $filtered = [];

        foreach ($reviews as $review) {
            $rating = isset($review['rating']) ? (int) $review['rating'] : 0;
            if ($rating < self::MIN_RATING_TO_STORE) {
                continue;
            }

            $text = $this->pickReviewText($review);
            if ($text === '' || ! $this->sentimentService->isPositive($text)) {
                continue;
            }

            $filtered[] = $review;
        }

        return $filtered;
    }

    /**
     * Ranks by rating (desc) then by text quality (length as proxy), returns up to $limit items.
     *
     * @param array<int, array<string, mixed>> $candidates
     * @return array<int, array<string, mixed>>
     */
    private function selectTopReviews(array $candidates, int $limit): array
    {
        usort($candidates, function (array $a, array $b) {
            $ratingA = (int) ($a['rating'] ?? 0);
            $ratingB = (int) ($b['rating'] ?? 0);
            if ($ratingB !== $ratingA) {
                return $ratingB <=> $ratingA;
            }
            $lenA = mb_strlen($this->pickReviewText($a));
            $lenB = mb_strlen($this->pickReviewText($b));

            return $lenB <=> $lenA;
        });

        return array_slice($candidates, 0, $limit);
    }

    private function pickReviewText(array $review): string
    {
        $en = trim((string) ($review['review_text_en'] ?? ''));
        $ar = trim((string) ($review['review_text_ar'] ?? ''));

        if ($en !== '') {
            return $en;
        }

        return $ar;
    }
}
