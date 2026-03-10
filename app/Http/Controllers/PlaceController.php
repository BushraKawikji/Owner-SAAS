<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\BusinessSetupService;
use App\Services\GooglePlacesPersistenceService;
use App\Services\GooglePlacesService;
use App\Services\ImageDownloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaceController extends Controller
{
    public function __construct(
        private readonly GooglePlacesService $placesService,
        private readonly GooglePlacesPersistenceService $persistenceService,
        private readonly ImageDownloadService $imageDownloadService,
        private readonly BusinessSetupService $businessSetupService,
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
        $placeId = $this->normalizePlaceId(urldecode($placeId));
        $result = $this->placesService->getFullDetails($placeId);

        return response()->json($result);
    }

    public function store(Request $request): JsonResponse
    {
        set_time_limit(600);

        $request->validate([
            'place_id' => ['required', 'string'],
        ]);

        $placeId = $this->normalizePlaceId((string) $request->input('place_id'));
        $userId = $request->user()->id;

        $existing = Business::where('user_id', $userId)->exists();

        if ($existing) {
            return response()->json([
                'error' => 'You have already registered a business.',
            ], 409);
        }

        $details = $this->placesService->getFullDetails($placeId);
        $business = $this->persistenceService->syncBusinessFromPlaceDetails($userId, $placeId, $details);

        $photoUrl = $details['photo'] ?? null;
        if (is_string($photoUrl) && $photoUrl !== '') {
            $storedLogoPath = $this->imageDownloadService->downloadAndCompressLogo($photoUrl, $business->id);
            if ($storedLogoPath !== null) {
                $business->update(['logo' => $storedLogoPath]);
            }
        }

        $pipelineResult = $this->businessSetupService->run($business);

        return response()->json([
            'success' => true,
            'business' => $business->fresh()->load('reviews'),
            'pipeline' => $pipelineResult,
        ], 201);
    }

    private function normalizePlaceId(string $placeId): string
    {
        $placeId = trim($placeId);

        if ($placeId === '') {
            return $placeId;
        }

        // Some clients accidentally send the resource name "places/{PLACE_ID}".
        if (str_starts_with($placeId, 'places/')) {
            $placeId = substr($placeId, strlen('places/'));
        }

        // If anything still contains a slash, keep the last segment.
        if (str_contains($placeId, '/')) {
            $segments = array_values(array_filter(explode('/', $placeId), fn ($s) => $s !== ''));
            $placeId = $segments !== [] ? (string) end($segments) : $placeId;
        }

        return $placeId;
    }
}
