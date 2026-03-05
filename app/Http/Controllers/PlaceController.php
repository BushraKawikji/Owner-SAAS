<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\BusinessSetupService;
use App\Services\GooglePlacesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlaceController extends Controller
{
    public function __construct(
        private readonly GooglePlacesService $placesService,
        private readonly BusinessSetupService $setupService,
    ) {}

    public function autocomplete(Request $request): JsonResponse
    {
        $request->validate([
            'query' => ['required', 'string'],
        ]);

        $results = $this->placesService->autocomplete(
            query: $request->query('query'),
            userKey: $request->user()?->id ?? $request->ip()
        );

        return response()->json($results);
    }

    public function details(string $placeId): JsonResponse
    {
        $result = $this->placesService->getDetails($placeId);

        return response()->json($result);
    }

    public function store(Request $request): JsonResponse
    {
        set_time_limit(600);

        $request->validate([
            'place_id' => ['required', 'string'],
        ]);

        $placeId = $request->input('place_id');
        $userId = $request->user()->id;

        $existing = Business::where('user_id', $userId)->exists();

        if ($existing) {
            return response()->json([
                'error' => 'You have already registered a business.',
            ], 409);
        }

        $details = $this->placesService->getFullDetails($placeId);

        $business = DB::transaction(function () use ($userId, $placeId, $details) {
            $business = Business::create([
                'user_id' => $userId,
                'google_places_id' => $placeId,
                'name_en' => $details['name_en'] ?? null,
                'name_ar' => $details['name_ar'] ?? null,
                'country_en' => $details['country_en'] ?? null,
                'country_ar' => $details['country_ar'] ?? null,
                'city_en' => $details['city_en'] ?? null,
                'city_ar' => $details['city_ar'] ?? null,
                'address_en' => $details['address_en'] ?? null,
                'address_ar' => $details['address_ar'] ?? null,
                'latitude' => $details['latitude'] ?? null,
                'longitude' => $details['longitude'] ?? null,
                'phone_number' => $details['phone_number'] ?? null,
                'website_url' => $details['website_url'] ?? null,
                'average_rating' => $details['average_rating'] ?? null,
                'ratings_count' => $details['total_ratings'] ?? 0,
                'operational_status' => $details['operational_status'] ?? null,
                'primary_category_en' => $details['primary_category_en'] ?? null,
                'primary_category_ar' => $details['primary_category_ar'] ?? null,
                'secondary_category_en' => $details['secondary_category_en'] ?? null,
                'secondary_category_ar' => $details['secondary_category_ar'] ?? null,
                'attributes_en' => $details['attributes_en'] ?? null,
                'attributes_ar' => $details['attributes_ar'] ?? null,
                'opening_hours' => $details['opening_hours'] ?? null,
            ]);

            $reviews = collect($details['reviews'] ?? [])->map(fn (array $review) => [
                'author_name' => $review['author_name'] ?? null,
                'review_text' => $review['review_text'] ?? null,
                'rating' => $review['rating'] ?? null,
            ]);

            if ($reviews->isNotEmpty()) {
                $business->reviews()->createMany($reviews->all());
            }

            return $business;
        });

        $pipelineResult = $this->setupService->run($business);

        return response()->json([
            'success' => true,
            'business' => $business->fresh()->load('reviews'),
            'pipeline' => $pipelineResult,
        ], 201);
    }
}
