<?php

namespace App\Http\Controllers;

use App\Services\GooglePlacesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaceController extends Controller
{
    public function __construct(
        private readonly GooglePlacesService $placesService,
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

    private function normalizePlaceId(string $placeId): string
    {
        $placeId = trim($placeId);

        if ($placeId === '') {
            return $placeId;
        }

        if (str_starts_with($placeId, 'places/')) {
            $placeId = substr($placeId, strlen('places/'));
        }

        if (str_contains($placeId, '/')) {
            $segments = array_values(array_filter(explode('/', $placeId), fn ($s) => $s !== ''));
            $placeId = $segments !== [] ? (string) end($segments) : $placeId;
        }

        return $placeId;
    }
}
