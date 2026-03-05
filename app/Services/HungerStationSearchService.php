<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Finds Hunger Station menu page URLs via OpenAI Responses API web search.
 *
 * What happens: Given the restaurant name (English and/or Arabic), the system searches
 * Saudi delivery platforms for the real menu page on hungerstation.com.
 *
 * How: Uses the OpenAI Responses API with the built-in web_search_preview tool (live
 * internet search). No geographic bias is passed; the prompt asks for Saudi Arabia in general.
 *
 * Output: A single URL pointing to the exact restaurant menu page, or null if not found.
 * Each returned URL is validated with an HTTP GET; only responses with status 200 and
 * content from hungerstation.com are accepted. Results are stored in hs_en_link (English
 * name search) and hs_ar_link (Arabic name search).
 */
class HungerStationSearchService
{
    private const OPENAI_RESPONSES_URL = 'https://api.openai.com/v1/responses';

    private const SEARCH_CONTEXT_SIZE = 'high';

    private const HUNGERSTATION_DOMAIN = 'hungerstation.com';

    private const URL_VALIDATION_TIMEOUT_SECONDS = 10;

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    private string $apiKey;

    private string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    /**
     * Finds Hunger Station menu page URLs (English and Arabic) via OpenAI web search,
     * then updates the business with hs_en_link and hs_ar_link.
     */
    public function findAndStoreHungerStationLinks(Business $business): void
    {
        $nameEn = $business->name_en ?? '';
        $nameAr = $business->name_ar ?? $nameEn;

        if ($nameEn === '') {
            Log::warning('HungerStationSearch: business has no name_en', ['business_id' => $business->id]);

            return;
        }

        $hsEnLink = $this->searchHungerStationUrl($nameEn, 'en');
        $hsArLink = $this->searchHungerStationUrl($nameAr, 'ar');

        $business->hs_en_link = $hsEnLink;
        $business->hs_ar_link = $hsArLink;
        $business->save();
    }

    /**
     * Calls OpenAI Responses API with web_search_preview to find Hunger Station menu URL.
     *
     * @return string|null The menu page URL or null if not found
     */
    private function searchHungerStationUrl(string $restaurantName, string $locale): ?string
    {
        $prompt = $this->buildPrompt($restaurantName, $locale);

        $payload = [
            'model' => $this->model,
            'input' => $prompt,
            'tools' => [
                [
                    'type' => 'web_search_preview',
                    'search_context_size' => self::SEARCH_CONTEXT_SIZE,
                ],
            ],
        ];

        $response = Http::withToken($this->apiKey)
            ->timeout(60)
            ->post(self::OPENAI_RESPONSES_URL, $payload);

        if ($response->failed()) {
            Log::error('HungerStationSearch: OpenAI API error', [
                'locale' => $locale,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return null;
        }

        $text = $this->extractOutputText($response->json());
        $url = $this->parseUrlFromResponse($text);

        if ($url !== null && ! $this->isValidHungerStationUrl($url)) {
            Log::info('HungerStationSearch: URL failed validation', ['locale' => $locale, 'url' => $url]);

            return null;
        }

        return $url;
    }

    /**
     * Verifies that the URL is a real Hunger Station page: HTTP 200 and content is from hungerstation.com.
     */
    private function isValidHungerStationUrl(string $url): bool
    {
        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(self::URL_VALIDATION_TIMEOUT_SECONDS)
                ->connectTimeout(5)
                ->get($url);

            if ($response->status() !== 200) {
                return false;
            }

            $body = $response->body();
            if (! str_contains($body, self::HUNGERSTATION_DOMAIN)) {
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::debug('HungerStationSearch: URL validation error', ['url' => $url, 'message' => $e->getMessage()]);

            return false;
        }
    }

    private function buildPrompt(string $restaurantName, string $locale): string
    {
        $localeHint = $locale === 'ar'
            ? ' Prefer the Arabic version of the menu (e.g. URL with /ar/ or Arabic site).'
            : ' Prefer the English version of the menu.';

        return sprintf(
            'Using web search, find the exact Hunger Station (%s) restaurant menu page for this restaurant name: "%s".%s ' .
            'Search only on %s, anywhere in Saudi Arabia (do not limit to any specific city). The result must be a single direct link to this restaurant\'s menu page — not a search results page, not a category, not a broken link. ' .
            'Reply with ONLY a JSON object: {"url": "https://..."} with the menu page URL, or {"url": null} if no valid menu page is found. No other text or explanation.',
            self::HUNGERSTATION_DOMAIN,
            $restaurantName,
            $localeHint,
            self::HUNGERSTATION_DOMAIN
        );
    }

    /**
     * @param array<string, mixed> $body
     */
    private function extractOutputText(array $body): string
    {
        $output = $body['output'] ?? [];

        foreach ($output as $item) {
            if (($item['type'] ?? '') !== 'message') {
                continue;
            }

            $content = $item['content'] ?? [];

            foreach ($content as $part) {
                if (($part['type'] ?? '') === 'output_text' && isset($part['text'])) {
                    return (string) $part['text'];
                }
            }
        }

        return '';
    }

    private function parseUrlFromResponse(string $text): ?string
    {
        $text = trim($text);

        if ($text === '') {
            return null;
        }

        if (preg_match('/\{[^{}]*"url"\s*:\s*null[^{}]*\}/', $text)) {
            return null;
        }

        if (preg_match('/"url"\s*:\s*"([^"]+)"/', $text, $m)) {
            $url = trim($m[1]);

            if (str_contains($url, self::HUNGERSTATION_DOMAIN) && filter_var($url, FILTER_VALIDATE_URL)) {
                return $url;
            }
        }

        if (preg_match('/(https:\/\/[^\s"]*' . preg_quote(self::HUNGERSTATION_DOMAIN, '/') . '[^\s"]*)/', $text, $m)) {
            $url = trim($m[1]);

            if (filter_var($url, FILTER_VALIDATE_URL)) {
                return $url;
            }
        }

        return null;
    }
}
