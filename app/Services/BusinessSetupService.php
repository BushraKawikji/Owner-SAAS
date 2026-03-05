<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates the full business setup pipeline after a place is selected:
 *
 * 1. Brand identity generation (authority headline, emotional sentence, hero image)
 * 2. HungerStation link discovery (EN + AR)
 * 3. Menu extraction with priority: HS → official website → AI generation
 * 4. AI completion for any incomplete data
 */
class BusinessSetupService
{
    public function __construct(
        private readonly BrandGenerationService $brandService,
        private readonly HungerStationSearchService $hsSearchService,
        private readonly MenuScraperService $menuScraperService,
        private readonly AiContentGenerationService $aiContentService,
    ) {}

    /**
     * Run the full pipeline. Safe to call synchronously (long-running).
     *
     * @return array{brand: bool, hs_links: bool, menu: bool, menu_source: string}
     */
    public function run(Business $business): array
    {
        $result = [
            'brand' => false,
            'hs_links' => false,
            'menu' => false,
            'menu_source' => 'none',
        ];

        $result['brand'] = $this->generateBrand($business);

        $result['hs_links'] = $this->findHungerStationLinks($business);

        [$menuExtracted, $menuSource] = $this->extractMenu($business);
        $result['menu'] = $menuExtracted;
        $result['menu_source'] = $menuSource;

        Log::info('BusinessSetup: pipeline complete', [
            'business_id' => $business->id,
            'result' => $result,
        ]);

        return $result;
    }

    private function generateBrand(Business $business): bool
    {
        try {
            $this->brandService->generate($business);

            return true;
        } catch (\Throwable $e) {
            Log::warning('BusinessSetup: brand generation failed', [
                'business_id' => $business->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function findHungerStationLinks(Business $business): bool
    {
        try {
            $this->hsSearchService->findAndStoreHungerStationLinks($business);
            $business->refresh();

            return ! empty($business->hs_en_link) || ! empty($business->hs_ar_link);
        } catch (\Throwable $e) {
            Log::warning('BusinessSetup: HS link search failed', [
                'business_id' => $business->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Priority: HungerStation extraction → official website → AI generation.
     *
     * @return array{0: bool, 1: string}
     */
    private function extractMenu(Business $business): array
    {
        if ($this->tryHungerStationMenu($business)) {
            return [true, 'hungerstation'];
        }

        if ($this->tryOfficialWebsiteMenu($business)) {
            return [true, 'website'];
        }

        if ($this->tryAiGeneration($business)) {
            return [true, 'ai_generated'];
        }

        return [false, 'none'];
    }

    private function tryHungerStationMenu(Business $business): bool
    {
        if (empty($business->hs_en_link) && empty($business->hs_ar_link)) {
            return false;
        }

        try {
            $result = $this->menuScraperService->scrapeHungerStationEnAndAr($business);

            return $result['persisted'];
        } catch (\Throwable $e) {
            Log::warning('BusinessSetup: HS menu scrape failed', [
                'business_id' => $business->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function tryOfficialWebsiteMenu(Business $business): bool
    {
        if (empty($business->website_url)) {
            return false;
        }

        try {
            return $this->menuScraperService->extractOfficialWebsite($business);
        } catch (\Throwable $e) {
            Log::warning('BusinessSetup: official website scrape failed', [
                'business_id' => $business->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function tryAiGeneration(Business $business): bool
    {
        try {
            return $this->aiContentService->extractWhenNoLinks($business);
        } catch (\Throwable $e) {
            Log::warning('BusinessSetup: AI content generation failed', [
                'business_id' => $business->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
