<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\AiContentGenerationService;
use App\Services\BrandGenerationService;
use App\Services\GooglePlacesPersistenceService;
use App\Services\GooglePlacesService;
use App\Services\HungerStationSearchService;
use App\Services\ImageDownloadService;
use App\Services\MenuScraperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BusinessPipelineController extends Controller
{
    public function __construct(
        private readonly GooglePlacesService $placesService,
        private readonly GooglePlacesPersistenceService $persistenceService,
        private readonly ImageDownloadService $imageDownloadService,
        private readonly HungerStationSearchService $hsSearchService,
        private readonly MenuScraperService $menuScraperService,
        private readonly BrandGenerationService $brandService,
        private readonly AiContentGenerationService $aiContentService,
    ) {}

    /**
     * Step 1: Extract business info from Google Places, store in DB, download logo.
     */
    public function extractInfo(Request $request): JsonResponse
    {
        $request->validate([
            'place_id' => ['required', 'string'],
        ]);

        $placeId = $this->normalizePlaceId((string) $request->input('place_id'));
        $userId = $request->user()->id;

        $existing = Business::where('user_id', $userId)->first();

        if ($existing) {
            return response()->json([
                'error' => 'business_exists',
                'business_id' => $existing->id,
            ], Response::HTTP_CONFLICT);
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

        return response()->json([
            'success' => true,
            'business_id' => $business->id,
            'business' => $business->fresh()->load('reviews'),
        ], Response::HTTP_CREATED);
    }

    /**
     * Step 2: Find HungerStation link → scrape menu, OR fall back to AI generation pipeline.
     */
    public function scrapeMenu(Request $request): JsonResponse
    {
        set_time_limit(600);

        $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
        ]);

        $business = Business::where('user_id', $request->user()->id)
            ->findOrFail($request->input('business_id'));

        $this->hsSearchService->findAndStoreHungerStationLinks($business);
        $business->refresh();

        if (filled($business->hs_link)) {
            return response()->json([
                'success' => true,
                'menu' => $this->scrapeFromHungerStation($business),
            ]);
        }

        return response()->json([
            'success' => true,
            'menu' => $this->runAiPipeline($business),
        ]);
    }

    /**
     * @return array{hs_link: string|null, scraped: bool, menu_source: string, message: string}
     */
    private function scrapeFromHungerStation(Business $business): array
    {
        $menuResult = [
            'hs_link' => $business->hs_link,
            'scraped' => false,
            'menu_source' => 'none',
            'message' => 'Scraping in progress.',
        ];

        try {
            $result = $this->menuScraperService->scrapeHungerStationEnAndAr($business);
            $menuResult['scraped'] = $result['persisted'];
            $menuResult['message'] = $result['message'];
            $menuResult['menu_source'] = $result['persisted'] ? 'hungerstation' : 'none';
        } catch (\Throwable $e) {
            $menuResult['message'] = 'Scraping failed: ' . $e->getMessage();
        }

        return $menuResult;
    }

    /**
     * No HS link found — run the full AI content generation pipeline:
     * determine type → (reuse menu OR generate logo + brand + menu).
     *
     * @return array{hs_link: null, scraped: bool, menu_source: string, message: string}
     */
    private function runAiPipeline(Business $business): array
    {
        try {
            $generated = $this->aiContentService->generateContent($business);

            return [
                'hs_link' => null,
                'scraped' => $generated,
                'menu_source' => $generated ? 'ai_generated' : 'none',
                'message' => $generated
                    ? 'AI-generated menu and brand assets created successfully.'
                    : 'AI generation pipeline did not produce results.',
            ];
        } catch (\Throwable $e) {
            return [
                'hs_link' => null,
                'scraped' => false,
                'menu_source' => 'none',
                'message' => 'AI generation failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Step 3: Generate brand identity (authority + emotional in AR/EN, hero image, color palette).
     * Skips generation if the AI pipeline in Step 2 already produced brand assets.
     */
    public function generateBrand(Request $request): JsonResponse
    {
        set_time_limit(300);

        $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
        ]);

        $business = Business::where('user_id', $request->user()->id)
            ->findOrFail($request->input('business_id'));

        $alreadyGenerated = filled($business->authority_headline_en)
            && filled($business->hero_img)
            && $business->brandColor()->exists();

        if (!$alreadyGenerated) {
            $this->brandService->generate($business);
            $business->refresh();
        }

        $business->load('brandColor');

        return response()->json([
            'success' => true,
            'brand' => [
                'authority_headline_en' => $business->authority_headline_en,
                'authority_headline_ar' => $business->authority_headline_ar,
                'emotional_sentence_en' => $business->emotional_sentence_en,
                'emotional_sentence_ar' => $business->emotional_sentence_ar,
                'hero_img' => $business->hero_img,
                'brand_colors' => $business->brandColor ? [
                    'primary' => $business->brandColor->primary_color,
                    'secondary' => $business->brandColor->secondary_color,
                    'accent' => $business->brandColor->accent_color,
                ] : null,
            ],
        ]);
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
