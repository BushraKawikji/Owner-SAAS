<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ContentSource;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MenuScraperService
{
    private const TIMEOUT_SECONDS = 120;
    private const SOURCE_TYPE_HUNGERSTATION = 'hungerstation';
    private const SOURCE_TYPE_WEBSITE = 'website';

    private string $baseUrl;

    public function __construct(
        private readonly MenuPersistenceService $persistenceService,
        private readonly MenuDataCompletionService $completionService,
    ) {
        $this->baseUrl = config('services.menu_scraper.url');
    }

    /**
     * @return array{persisted: bool, message: string, content_source: ContentSource|null}
     */
    public function scrapeHungerStationEnAndAr(Business $business): array
    {
        $url = $business->hs_link;

        if (!$url) {
            return $this->failureResult('No HungerStation EN link found for this business.');
        }

        return $this->scrapeAndPersist($business, $url, self::SOURCE_TYPE_HUNGERSTATION);
    }

    /**
     * @return array{persisted: bool, message: string, content_source: ContentSource|null}
     */
    public function extractOfficialWebsite(Business $business): array
    {
        $url = $business->website_url;

        if (!$url) {
            return $this->failureResult('No website URL found for this business.');
        }

        return $this->scrapeAndPersist($business, $url, self::SOURCE_TYPE_WEBSITE);
    }

    /**
     * @return array{persisted: bool, message: string, content_source: ContentSource|null}
     */
    public function scrapeUrl(Business $business, string $url, string $sourceType = self::SOURCE_TYPE_HUNGERSTATION): array
    {
        return $this->scrapeAndPersist($business, $url, $sourceType);
    }

    /**
     * @return array{persisted: bool, message: string, content_source: ContentSource|null}
     */
    private function scrapeAndPersist(Business $business, string $url, string $sourceType): array
    {
        try {
            $scraperResponse = $this->callScraper($url);
        } catch (RequestException $e) {
            Log::error('Menu scraper HTTP error', [
                'business_id' => $business->id,
                'url' => $url,
                'status' => $e->response?->status(),
            ]);

            return $this->failureResult(
                'Scraper service returned an error (HTTP ' . ($e->response?->status() ?? 'unknown') . ').'
            );
        }

        $categories = $scraperResponse['categories'] ?? [];
        $categoryCount = count($categories);
        $itemCount = collect($categories)->sum(fn (array $cat) => count($cat['items'] ?? []));

        if ($categoryCount === 0) {
            return $this->failureResult('Scraper returned no menu categories.');
        }

        $contentSource = $this->persistenceService->persist($business, $scraperResponse, $sourceType);

        try {
            $this->completionService->complete($contentSource);
        } catch (\Throwable $e) {
            Log::warning('MenuDataCompletion: completion failed after scrape', [
                'business_id' => $business->id,
                'content_source_id' => $contentSource->id,
                'message' => $e->getMessage(),
            ]);
        }

        return [
            'persisted' => true,
            'message' => "Scraped and stored {$categoryCount} categories with {$itemCount} items.",
            'content_source' => $contentSource->load(['menuCategories.items']),
        ];
    }

    private function callScraper(string $url): array
    {
        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->post("{$this->baseUrl}/scrape", ['url' => $url]);

        $response->throw();

        return $response->json();
    }

    /**
     * @return array{persisted: bool, message: string, content_source: null}
     */
    private function failureResult(string $message): array
    {
        return [
            'persisted' => false,
            'message' => $message,
            'content_source' => null,
        ];
    }
}
