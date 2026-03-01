<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\GooglePlacesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlaceController extends Controller
{
    public function __construct(
        private readonly GooglePlacesService $placesService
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

        $categories = $details['categories'] ?? [];
        $primaryCategory = $categories[0] ?? null;
        $secondaryCategories = array_slice($categories, 1) ?: null;

        $business = DB::transaction(function () use ($userId, $placeId, $details, $primaryCategory, $secondaryCategories) {
            $business = Business::create([
                'user_id' => $userId,
                'google_place_id' => $placeId,
                'business_name' => $details['name'],
                'country' => $details['country'],
                'city' => $details['city'],
                'formatted_address' => $details['formatted_address'],
                'latitude' => $details['latitude'],
                'longitude' => $details['longitude'],
                'phone_number' => $details['phone_number'],
                'website_url' => $details['website_url'],
                'google_rating' => $details['average_rating'],
                'total_ratings' => $details['total_ratings'] ?? 0,
                'operational_status' => $details['operational_status'],
                'primary_category' => $primaryCategory,
                'secondary_categories' => $secondaryCategories,
                'opening_hours' => $details['opening_hours'],
            ]);

            $reviews = collect($details['reviews'])->map(fn (array $review) => [
                'author_name' => $review['author_name'],
                'rating' => $review['rating'],
                'review_text' => $review['text'],
                'reviewed_at' => $review['time'],
            ]);

            if ($reviews->isNotEmpty()) {
                $business->reviews()->createMany($reviews->all());
            }

            return $business;
        });

        return response()->json([
            'success' => true,
            'business' => $business->load('reviews'),
        ], 201);
    }
}
