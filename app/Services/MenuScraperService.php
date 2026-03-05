<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ContentSource;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Menu scraper: fetches full raw HTML (direct HTTP GET with browser User-Agent), extracts branding
 * via regex (JSON-LD logo), then menu items via chunked parallel GPT-4o extraction. Validates
 * completeness and fills missing fields (including AI-generated logo/item images) before persisting.
 *
 * Flow: Fetch HTML (cap 120k chars) → Branding extraction (logo from schema.image, download & store path) →
 * Chunk HTML (40k chars each) → Parallel GPT-4o extraction (name_ar/en, description, price, picture_url, category) →
 * Validate/complete missing elements → Persist categories/items (remote images downloaded, AI images generated & stored).
 *
 * When no HungerStation link exists: use website_url and GPT web search to find menu page URL, then same pipeline.
 * When no link at all: handled separately (caller provides mechanism).
 */
class MenuScraperService
{
    /** Real browser User-Agent to avoid bot detection; no headless browser. */
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';

    /** Full HTML string capped at 120k chars (covers entire menu section). */
    private const HTML_CAP = 120_000;

    /** Chunk size for parallel GPT extraction (~8k tokens each). */
    private const CHUNK_SIZE = 40_000;

    /** OpenAI request timeout; keep under 1 minute (platform restriction). */
    private const OPENAI_TIMEOUT_SECONDS = 55;

    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';

    private const OPENAI_RESPONSES_URL = 'https://api.openai.com/v1/responses';

    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';

    private const MIN_HTML_CONTENT_LENGTH = 2000;

    /** Minimum visible text length (after stripping script/style) to consider the page valid. */
    private const MIN_VISIBLE_TEXT_LENGTH = 300;

    /** For official website: accept HTML if raw length >= this (SPAs often have little visible text). */
    private const MIN_HTML_LENGTH_OFFICIAL_WEBSITE = 1000;

    private const ITEM_IMAGE_PROMPT = 'Professional food photography of "%s", Saudi Arabian cuisine. Overhead shot on a clean white plate, restaurant menu style, natural daylight lighting, high resolution, no text, no watermarks, photorealistic.';

    private const ITEM_IMAGE_DELAY_SECONDS = 1;

    private const FETCH_TIMEOUT = 45;

    private const DEFAULT_CURRENCY = 'SAR';

    private string $apiKey;

    private string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    /**
     * Scrape Hunger Station English menu page: fetch HTML, extract branding + menu, validate/complete, persist.
     *
     * @return bool True if menu data was persisted
     */
    public function scrapeHungerStationEn(Business $business): bool
    {
        $url = $business->hs_en_link;
        if (empty($url)) {
            Log::info('MenuScraper: hs_en_link empty', ['business_id' => $business->id]);

            return false;
        }

        return $this->scrapeSource($business, $url, 'hungerstation', 'en');
    }

    /**
     * Scrape Hunger Station Arabic menu page: fetch HTML, extract branding + menu, validate/complete, persist.
     *
     * @return bool True if menu data was persisted
     */
    public function scrapeHungerStationAr(Business $business): bool
    {
        $url = $business->hs_ar_link;
        if (empty($url)) {
            Log::info('MenuScraper: hs_ar_link empty', ['business_id' => $business->id]);

            return false;
        }

        return $this->scrapeSource($business, $url, 'hungerstation', 'ar');
    }

    /**
     * Run both Hunger Station EN and AR scrapes in order. Use this for a single "Scrape HS" action.
     *
     * @return array{persisted: bool, message: string}
     */
    public function scrapeHungerStationEnAndAr(Business $business): array
    {
        $persistedEn = $this->scrapeHungerStationEn($business);
        $persistedAr = $this->scrapeHungerStationAr($business);
        $persisted = $persistedEn || $persistedAr;

        $message = $persisted
            ? 'Menu data saved from Hunger Station. Check menu items and AI-generated images below.'
            : $this->reasonNoDataRetrieved($business);

        return ['persisted' => $persisted, 'message' => $message];
    }

    private function reasonNoDataRetrieved(Business $business): string
    {
        $hasEn = ! empty($business->hs_en_link);
        $hasAr = ! empty($business->hs_ar_link);
        if (! $hasEn && ! $hasAr) {
            return 'No Hunger Station links set for this business. Set EN and/or AR links on the Hunger Station test page first, then try again.';
        }

        return 'No menu data could be retrieved. The page may be unreachable, blocked, or the menu structure may have changed. Check that the HS links are correct and try again.';
    }

    /**
     * Official website scraping only. Steps:
     * 1) Resolve menu URL (GPT search → common paths like /menu, /food → else base website_url).
     * 2) Fetch full raw HTML via direct HTTP GET with browser User-Agent.
     * 3) Accept HTML if non-empty and length >= MIN_HTML_LENGTH_OFFICIAL_WEBSITE (no visible-text requirement; SPAs ok).
     * 4) Extract branding (logo from JSON-LD, download and store path), then menu items (chunked parallel GPT-4o).
     * 5) Validate/complete missing fields and persist. Returns true if menu data was persisted.
     */
    public function extractOfficialWebsite(Business $business): bool
    {
        $baseUrl = $business->website_url;
        if (empty($baseUrl)) {
            Log::info('MenuScraper [website]: website_url empty', ['business_id' => $business->id]);

            return false;
        }

        $baseUrl = rtrim($baseUrl, '/');

        // Step 1: Resolve URL to fetch (menu page or base)
        $urlToFetch = $this->resolveOfficialWebsiteMenuUrl($business, $baseUrl);
        Log::info('MenuScraper [website]: resolved URL', [
            'business_id' => $business->id,
            'url' => $urlToFetch,
        ]);

        // Step 2: Fetch raw HTML (direct GET, browser User-Agent)
        $html = $this->fetchHtml($urlToFetch);
        if ($html === '') {
            Log::warning('MenuScraper [website]: fetch returned empty HTML', [
                'business_id' => $business->id,
                'url' => $urlToFetch,
            ]);

            return false;
        }

        // Step 3: For official website we accept any non-tiny HTML (SPAs often have little visible text)
        if (! $this->isHtmlAcceptableForOfficialWebsite($html)) {
            Log::warning('MenuScraper [website]: HTML too short', [
                'business_id' => $business->id,
                'url' => $urlToFetch,
                'length' => mb_strlen($html),
            ]);

            return false;
        }

        // Step 4 & 5: Same pipeline as HungerStation — branding, chunked extraction, validate/complete, persist
        $persisted = $this->scrapeSourceWithHtml($business, $urlToFetch, $html, 'website');
        Log::info('MenuScraper [website]: pipeline finished', [
            'business_id' => $business->id,
            'persisted' => $persisted,
        ]);

        return $persisted;
    }

    /**
     * Resolve which URL to fetch for official website: GPT search → common menu paths → base URL.
     */
    private function resolveOfficialWebsiteMenuUrl(Business $business, string $baseUrl): string
    {
        $menuUrl = $this->searchOfficialWebsiteMenuUrl($business);
        if ($menuUrl !== null) {
            return $menuUrl;
        }

        Log::info('MenuScraper [website]: GPT search returned no URL, trying common paths', [
            'business_id' => $business->id,
        ]);
        $menuUrl = $this->tryCommonMenuPathsForOfficialWebsite($baseUrl);
        if ($menuUrl !== null) {
            return $menuUrl;
        }

        return $baseUrl;
    }

    /**
     * True if HTML is acceptable for official website scraping (raw length >= threshold).
     * We do not require visible text length here — many sites are SPAs with minimal server-rendered content.
     */
    private function isHtmlAcceptableForOfficialWebsite(string $html): bool
    {
        return mb_strlen(trim($html)) >= self::MIN_HTML_LENGTH_OFFICIAL_WEBSITE;
    }

    /**
     * Try common menu path suffixes on the same domain. For official website we accept HTML that
     * is long enough (raw length), not necessarily with high visible-text content.
     */
    private function tryCommonMenuPathsForOfficialWebsite(string $baseUrl): ?string
    {
        $paths = [
            '/menu',
            '/en/menu',
            '/ar/menu',
            '/food',
            '/order',
            '/our-menu',
            '/breakfast',
            '/breakfast-menu',
            '/food-menu',
            '/قائمة',
        ];

        foreach ($paths as $path) {
            $url = $baseUrl . $path;
            $html = $this->fetchHtml($url);
            if ($html !== '' && mb_strlen($html) >= self::MIN_HTML_LENGTH_OFFICIAL_WEBSITE) {
                Log::info('MenuScraper [website]: found page via common path', ['url' => $url]);

                return $url;
            }
        }

        return null;
    }

    /**
     * Delegates to AiContentGenerationService when no HS links and no official website.
     */
    public function extractWhenNoLinks(Business $business): bool
    {
        return app(AiContentGenerationService::class)->extractWhenNoLinks($business);
    }

    /**
     * Shared pipeline: fetch HTML, branding, chunked extraction, validate/complete, persist.
     * When Hunger Station link exists, official website scraping is not used (no fallback).
     *
     * @return bool True if menu data was persisted
     */
    private function scrapeSource(Business $business, string $url, string $sourceType, ?string $locale): bool
    {
        $html = $this->fetchHtml($url);
        if ($html === '') {
            Log::info('MenuScraper: fetch returned empty HTML', ['business_id' => $business->id, 'url' => $url]);

            return false;
        }

        return $this->scrapeSourceWithHtml($business, $url, $html, $sourceType);
    }

    /**
     * Runs branding extraction, menu extraction, validate/complete, and persist using pre-fetched HTML.
     *
     * @return bool True if menu data was persisted
     */
    private function scrapeSourceWithHtml(Business $business, string $url, string $html, string $sourceType): bool
    {
        $logoUrl = $this->extractLogoFromHtml($html);
        $logoPath = $logoUrl !== null ? $this->downloadAndStoreImage($logoUrl, 'logos') : null;
        $coverUrl = $this->extractCoverFromHtml($html);

        if ($logoPath !== null) {
            $business->logo = $logoPath;
        }
        if ($coverUrl !== null) {
            $business->hero_img = $coverUrl;
        }
        $business->save();

        $extracted = $this->extractMenuFromHtml($html, $sourceType);

        if ($this->isEmptyResult($extracted) && $logoPath === null && $coverUrl === null) {
            Log::info('MenuScraper: no menu items extracted and no branding', ['business_id' => $business->id, 'url' => $url]);

            return false;
        }

        $extracted = $this->validateAndComplete($business, $extracted, $logoPath, $coverUrl);
        $this->persistContent($business, $url, $sourceType, $extracted);

        return true;
    }

    private function fetchHtml(string $url): string
    {
        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(self::FETCH_TIMEOUT)
                ->get($url);

            if (! $response->successful()) {
                return '';
            }

            return $response->body();
        } catch (\Throwable $e) {
            Log::warning('MenuScraper: fetch failed', ['url' => $url, 'message' => $e->getMessage()]);

            return '';
        }
    }

    /**
     * Uses OpenAI Responses API with web_search to find the menu page URL on the business website.
     * Searches with keywords like "menu", "قائمة", "food", "prices" scoped to the site.
     */
    private function searchOfficialWebsiteMenuUrl(Business $business): ?string
    {
        $siteUrl = $business->website_url;
        $nameEn = $business->name_en ?? '';
        $nameAr = $business->name_ar ?? $nameEn;

        $prompt = sprintf(
            'Find the direct URL to the restaurant/food MENU page on this website: %s. ' .
            'Business name: "%s" (Arabic: "%s"). ' .
            'Look for a page that lists menu items, dishes, prices (e.g. /menu, /food, /order, قائمة, منيو). ' .
            'Return ONLY a JSON object: {"url": "https://..."} with the full menu page URL, or {"url": null} if no menu page found. No other text.',
            $siteUrl,
            $nameEn,
            $nameAr
        );

        $payload = [
            'model' => $this->model,
            'input' => $prompt,
            'tools' => [
                [
                    'type' => 'web_search_preview',
                    'search_context_size' => 'high',
                    'user_location' => [
                        'type' => 'approximate',
                        'country' => 'SA',
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(60)
                ->post(self::OPENAI_RESPONSES_URL, $payload);

            if (! $response->successful()) {
                return null;
            }

            $text = $this->extractResponsesOutputText($response->json());
            $url = $this->parseUrlFromSearchResponse($text, $siteUrl);

            if ($url !== null && ! $this->isValidWebsiteUrl($url, $siteUrl)) {
                return null;
            }

            return $url;
        } catch (\Throwable $e) {
            Log::debug('MenuScraper: official website menu search failed', [
                'business_id' => $business->id,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param array<string, mixed> $body
     */
    private function extractResponsesOutputText(array $body): string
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

    private function parseUrlFromSearchResponse(string $text, string $baseSiteUrl): ?string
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
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                return $url;
            }
        }
        $host = parse_url($baseSiteUrl, PHP_URL_HOST);
        if ($host && preg_match('/https?:\/\/[^\s"\'<>]+/i', $text, $m)) {
            $candidate = trim($m[0], '.,);');
            if (str_contains($candidate, $host) && filter_var($candidate, FILTER_VALIDATE_URL)) {
                return $candidate;
            }
        }

        return null;
    }

    private function isValidWebsiteUrl(string $url, string $baseSiteUrl): bool
    {
        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(15)
                ->get($url);

            if (! $response->successful()) {
                return false;
            }
            $baseHost = parse_url($baseSiteUrl, PHP_URL_HOST);
            $urlHost = parse_url($url, PHP_URL_HOST);

            return $baseHost !== null && $urlHost !== null && $urlHost === $baseHost;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ensures the HTML is a real page with meaningful content (not empty, not just scripts).
     */
    private function isHtmlPageWithData(string $html): bool
    {
        $html = trim($html);
        if (mb_strlen($html) < self::MIN_HTML_CONTENT_LENGTH) {
            return false;
        }
        $stripped = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $html);
        $stripped = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $stripped);
        $stripped = strip_tags($stripped);
        $stripped = preg_replace('/\s+/', ' ', $stripped);
        $textLength = mb_strlen(trim($stripped));

        return $textLength >= self::MIN_VISIBLE_TEXT_LENGTH;
    }

    private function extractLogoFromHtml(string $html): ?string
    {
        if (! preg_match('/<script[^>]*type\s*=\s*["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $block)) {
            return null;
        }

        $json = json_decode(trim($block[1]), true);
        if (! is_array($json)) {
            return null;
        }

        if (isset($json['@type']) && $json['@type'] === 'Restaurant' && ! empty($json['image'])) {
            $image = $json['image'];
            $url = is_string($image) ? $image : ($image['url'] ?? null);

            return $this->normalizeUrl($url);
        }

        if (isset($json['@graph']) && is_array($json['@graph'])) {
            foreach ($json['@graph'] as $node) {
                if (isset($node['@type']) && $node['@type'] === 'Restaurant' && ! empty($node['image'])) {
                    $image = $node['image'];
                    $url = is_string($image) ? $image : ($image['url'] ?? null);

                    return $this->normalizeUrl($url);
                }
            }
        }

        return null;
    }

    private function extractCoverFromHtml(string $html): ?string
    {
        if (preg_match('/<meta[^>]+(?:property|name)\s*=\s*["\'](?:og:image|twitter:image)["\'][^>]+content\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) {
            return $this->normalizeUrl($m[1]);
        }
        if (preg_match('/<meta[^>]+content\s*=\s*["\']([^"\']+)["\'][^>]+(?:property|name)\s*=\s*["\'](?:og:image|twitter:image)["\']/i', $html, $m)) {
            return $this->normalizeUrl($m[1]);
        }

        return null;
    }

    private function normalizeUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        $url = trim($url);
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        return null;
    }

    /**
     * Chunked parallel extraction: HTML capped at 120k chars, split into 40k-char chunks, all sent to gpt-4o in parallel.
     * Temperature 0, max_tokens 8000 per chunk. DO NOT invent — only extract what exists in the HTML.
     *
     * @return array{categories: array<int, array{name_en: ?string, name_ar: ?string}>, items: array<int, array{name_en: ?string, name_ar: ?string, description_en: ?string, description_ar: ?string, price: ?float, picture_url: ?string, category: ?string}>}
     */
    private function extractMenuFromHtml(string $html, string $sourceType): array
    {
        $html = mb_substr($html, 0, self::HTML_CAP);
        $chunks = $this->chunkString($html, self::CHUNK_SIZE);

        $systemPrompt = 'You extract structured menu data from HTML. Reply with ONLY valid JSON, no markdown. ' .
            'Schema: {"categories":[{"name_en":"","name_ar":""}],"items":[{"name_en":"","name_ar":"","description_en":"","description_ar":"","price":number or null,"picture_url":"","category":"category name for grouping"}]}. ' .
            'Use null for missing fields. DO NOT invent data — only extract what exists in the HTML. ' .
            'name_ar: exact Arabic text from the page. name_en: exact English text. description_ar/description_en: exact description text. ' .
            'price: exact number from the page. picture_url: full URL from src or data-src attribute of <img> tags for the item. category: section/category heading the item falls under.';

        $promptInstruction = $sourceType === 'hungerstation'
            ? 'Extract menu categories and items from this Hunger Station restaurant page HTML. Use exact text from the page. For category use the section heading. Output JSON only.'
            : 'Extract menu categories and items from this restaurant/food website HTML. Use exact text from the page. For category use the section heading. Output JSON only.';

        $payloads = [];
        foreach ($chunks as $chunk) {
            $payloads[] = [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $promptInstruction . "\n\nHTML chunk:\n" . $chunk],
                ],
                'temperature' => 0,
                'max_tokens' => 8000,
                'response_format' => ['type' => 'json_object'],
            ];
        }

        $responses = $this->callOpenAIParallel($payloads);
        $merged = ['categories' => [], 'items' => []];

        $categoryNames = [];
        $itemsByKey = [];

        foreach ($responses as $body) {
            $text = $body['choices'][0]['message']['content'] ?? '';
            $data = json_decode($text, true);
            if (! is_array($data)) {
                continue;
            }

            foreach ($data['categories'] ?? [] as $cat) {
                $nameAr = $cat['name_ar'] ?? $cat['nameAr'] ?? null;
                $nameEn = $cat['name_en'] ?? $cat['nameEn'] ?? null;
                if (($nameAr ?? $nameEn) === null) {
                    continue;
                }
                $key = mb_strtolower(trim($nameAr ?? $nameEn ?? ''));
                if ($key !== '' && ! isset($categoryNames[$key])) {
                    $categoryNames[$key] = true;
                    $merged['categories'][] = ['name_en' => $nameEn, 'name_ar' => $nameAr];
                }
            }

            foreach ($data['items'] ?? [] as $item) {
                $nameAr = $item['name_ar'] ?? $item['nameAr'] ?? null;
                $nameEn = $item['name_en'] ?? $item['nameEn'] ?? null;
                $key = mb_strtolower(trim($nameAr ?? $nameEn ?? ''));
                if ($key === '' || isset($itemsByKey[$key])) {
                    continue;
                }
                $itemsByKey[$key] = true;
                $merged['items'][] = [
                    'name_en' => $nameEn,
                    'name_ar' => $nameAr,
                    'description_en' => $item['description_en'] ?? $item['descriptionEn'] ?? null,
                    'description_ar' => $item['description_ar'] ?? $item['descriptionAr'] ?? null,
                    'price' => isset($item['price']) ? (float) $item['price'] : null,
                    'picture_url' => $item['picture_url'] ?? $item['imageUrl'] ?? null,
                    'category' => $item['category'] ?? null,
                ];
            }
        }

        return $merged;
    }

    /**
     * @param array{array} $payloads
     * @return array<int, array>
     */
    private function callOpenAIParallel(array $payloads): array
    {
        $apiKey = $this->apiKey;
        $responses = Http::pool(function ($pool) use ($payloads, $apiKey) {
            return array_map(
                fn (array $p) => $pool->withToken($apiKey)->timeout(self::OPENAI_TIMEOUT_SECONDS)->post(self::OPENAI_CHAT_URL, $p),
                $payloads
            );
        });

        $result = [];
        foreach ($responses as $i => $response) {
            if ($response->successful()) {
                $result[] = $response->json();
            }
        }

        return $result;
    }

    private function chunkString(string $s, int $size): array
    {
        $chunks = [];
        $len = mb_strlen($s);
        for ($i = 0; $i < $len; $i += $size) {
            $chunks[] = mb_substr($s, $i, $size);
        }

        return $chunks ?: [''];
    }

    private function isEmptyResult(array $extracted): bool
    {
        $emptyCats = empty($extracted['categories']);
        $emptyItems = empty($extracted['items']);

        return $emptyCats && $emptyItems;
    }

    /**
     * Validate completeness; fill only missing fields via AI (preserve existing scraped data).
     * Uses business type and categories for context. Generates logo from business name + google categories if missing.
     * AI-generated item images are downloaded and stored; path stored in picture_url.
     *
     * @param array{categories: array, items: array} $extracted
     * @param string|null $logoPath Already-downloaded logo path, or null to generate
     * @return array{categories: array, items: array, logo_url: ?string, cover_url: ?string}
     */
    private function validateAndComplete(Business $business, array $extracted, ?string $logoPath, ?string $coverUrl): array
    {
        $categories = $extracted['categories'] ?? [];
        $items = $extracted['items'] ?? [];

        $categories = $this->completeCategories($business, $categories);
        $items = $this->completeItems($business, $items, $categories);
        $items = $this->fillMissingItemImages($items);

        $logo = $logoPath;
        if ($logo === null) {
            $logo = $this->generateLogoWithAi($business);
        }

        return [
            'categories' => $categories,
            'items' => $items,
            'logo_url' => $logo,
            'cover_url' => $coverUrl,
        ];
    }

    /**
     * @param array<int, array{name_en: ?string, name_ar: ?string}> $categories
     * @return array<int, array{name_en: ?string, name_ar: ?string}>
     */
    private function completeCategories(Business $business, array $categories): array
    {
        $primaryEn = $business->primary_category_en;
        $primaryAr = $business->primary_category_ar;
        $secondaryEn = $business->secondary_category_en;
        $secondaryAr = $business->secondary_category_ar;

        $completed = [];
        foreach ($categories as $cat) {
            $nameEn = $cat['name_en'] ?? null;
            $nameAr = $cat['name_ar'] ?? null;
            if (($nameEn ?? $nameAr) === null) {
                $nameEn = $nameEn ?? $primaryEn;
                $nameAr = $nameAr ?? $primaryAr;
            }
            $completed[] = ['name_en' => $nameEn, 'name_ar' => $nameAr];
        }

        if (empty($completed) && ($primaryEn ?? $primaryAr)) {
            $completed[] = ['name_en' => $primaryEn, 'name_ar' => $primaryAr];
        }

        return $completed;
    }

    /**
     * @param array<int, array> $items
     * @param array<int, array{name_en: ?string, name_ar: ?string}> $categories
     * @return array<int, array>
     */
    private function completeItems(Business $business, array $items, array $categories): array
    {
        $needsCompletion = false;
        foreach ($items as $item) {
            if ($this->itemHasMissingFields($item)) {
                $needsCompletion = true;
                break;
            }
        }

        if (! $needsCompletion) {
            return $items;
        }

        $context = [
            'primary_category_en' => $business->primary_category_en,
            'primary_category_ar' => $business->primary_category_ar,
            'secondary_category_en' => $business->secondary_category_en,
            'secondary_category_ar' => $business->secondary_category_ar,
            'categories' => $categories,
            'business_name_en' => $business->name_en,
            'business_name_ar' => $business->name_ar,
        ];

        $response = Http::withToken($this->apiKey)
            ->timeout(self::OPENAI_TIMEOUT_SECONDS)
            ->post(self::OPENAI_CHAT_URL, [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You complete missing fields in menu items. Reply with ONLY valid JSON: {"items": [{"name_en","name_ar","description_en","description_ar","price","picture_url","category"}]}. Preserve all existing scraped values; generate ONLY missing fields using context (menu category, business type, business name). If an entire category or item is missing you may generate appropriate categories/items from the business type. Be logically consistent. Use null if still unknown.',
                    ],
                    [
                        'role' => 'user',
                        'content' => json_encode($context) . "\n\nCurrent items (complete only missing fields):\n" . json_encode($items),
                    ],
                ],
                'temperature' => 0.2,
                'max_tokens' => 8000,
                'response_format' => ['type' => 'json_object'],
            ]);

        if (! $response->successful()) {
            return $items;
        }

        $data = $response->json('choices.0.message.content');
        $decoded = is_string($data) ? json_decode($data, true) : $data;
        if (is_array($decoded) && isset($decoded['items']) && is_array($decoded['items'])) {
            return $this->normalizeItemKeys($decoded['items']);
        }

        return $items;
    }

    /**
     * Normalize menu item array keys (snake_case). Used by AiContentGenerationService.
     *
     * @param array<int, array> $items
     * @return array<int, array>
     */
    public function normalizeItemKeys(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            $out[] = [
                'name_en' => $item['name_en'] ?? $item['nameEn'] ?? null,
                'name_ar' => $item['name_ar'] ?? $item['nameAr'] ?? null,
                'description_en' => $item['description_en'] ?? $item['descriptionEn'] ?? null,
                'description_ar' => $item['description_ar'] ?? $item['descriptionAr'] ?? null,
                'price' => isset($item['price']) ? (float) $item['price'] : null,
                'picture_url' => $item['picture_url'] ?? $item['imageUrl'] ?? null,
                'category' => $item['category'] ?? null,
            ];
        }

        return $out;
    }

    private function itemHasMissingFields(array $item): bool
    {
        $required = ['name_en', 'name_ar', 'description_en', 'description_ar', 'price', 'picture_url', 'category'];
        foreach ($required as $key) {
            $v = $item[$key] ?? $item[Str::camel($key)] ?? null;
            if ($v === null || $v === '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate business logo via DALL-E 3. Used by AiContentGenerationService and for completion when logo missing.
     */
    public function generateLogoWithAi(Business $business): ?string
    {
        $name = $business->name_en ?? $business->name_ar ?? 'Restaurant';
        $primary = $business->primary_category_en ?? $business->primary_category_ar ?? '';
        $secondary = $business->secondary_category_en ?? $business->secondary_category_ar ?? '';

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(60)
                ->post(self::OPENAI_IMAGE_URL, [
                    'model' => 'dall-e-3',
                    'prompt' => "Professional restaurant or business logo, clean and minimal. Business name: {$name}. Type: {$primary}. {$secondary}. No text in image, iconic symbol or mark only.",
                    'n' => 1,
                    'size' => '1024x1024',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $url = $response->json('data.0.url');
            if (empty($url)) {
                return null;
            }

            return $this->downloadAndStoreImage($url, 'logos');
        } catch (\Throwable $e) {
            Log::warning('MenuScraper: logo generation failed', ['business_id' => $business->id, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * For each item with missing picture_url, generates an image via DALL-E and stores it. Used in AI completion for both Hunger Station and official website.
     *
     * @param array<int, array> $items
     * @return array<int, array>
     */
    private function fillMissingItemImages(array $items): array
    {
        $filled = [];
        foreach ($items as $item) {
            $pictureUrl = $item['picture_url'] ?? $item['imageUrl'] ?? null;
            if ($pictureUrl === null || $pictureUrl === '') {
                $path = $this->generateItemImage($item);
                $item['picture_url'] = $path;
                sleep(self::ITEM_IMAGE_DELAY_SECONDS);
            }
            $filled[] = $item;
        }

        return $filled;
    }

    /**
     * Generates a food photo for a menu item using DALL-E 3. Used by AiContentGenerationService and for completion.
     */
    public function generateItemImage(array $item): ?string
    {
        $nameEn = $item['name_en'] ?? $item['nameEn'] ?? null;
        $nameAr = $item['name_ar'] ?? $item['nameAr'] ?? null;
        $itemName = trim((string) ($nameEn ?? $nameAr ?? 'dish'));

        if ($itemName === '') {
            $itemName = 'dish';
        }

        $prompt = sprintf(self::ITEM_IMAGE_PROMPT, $itemName);

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(60)
                ->post(self::OPENAI_IMAGE_URL, [
                    'model' => 'dall-e-3',
                    'prompt' => $prompt,
                    'n' => 1,
                    'size' => '1024x1024',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $url = $response->json('data.0.url');
            if (empty($url)) {
                return null;
            }

            return $this->downloadAndStoreImage($url, 'food-images');
        } catch (\Throwable $e) {
            Log::debug('MenuScraper: item image generation failed', ['item' => $itemName, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Downloads image from URL and stores under storage/app/public/{folder}. Returns stored path or null on failure.
     */
    public function downloadAndStoreImage(string $url, string $folder): ?string
    {
        $response = Http::timeout(30)->get($url);
        if (! $response->successful()) {
            return null;
        }

        $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
        $filename = Str::uuid() . '.' . $ext;
        $dir = storage_path('app/public/' . $folder);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($dir . '/' . $filename, $response->body());

        return 'storage/' . $folder . '/' . $filename;
    }

    /**
     * Persist extracted/generated menu to content_sources, menu_categories, menu_items. Used by AiContentGenerationService.
     *
     * @param array{categories: array, items: array, logo_url: ?string, cover_url: ?string} $extracted
     */
    public function persistContent(Business $business, string $sourceUrl, string $sourceType, array $extracted): void
    {
        DB::transaction(function () use ($business, $sourceUrl, $sourceType, $extracted) {
            $business->logo = $extracted['logo_url'] ?? $business->logo;
            $business->hero_img = $extracted['cover_url'] ?? $business->hero_img;
            $business->save();

            $contentSource = ContentSource::create([
                'business_id' => $business->id,
                'source_type' => $sourceType,
                'source_url' => $sourceUrl,
                'is_found' => true,
            ]);

            $categoryOrder = 0;
            $categoryNameToId = [];
            $categoriesList = $extracted['categories'];

            if (empty($categoriesList) && ! empty($extracted['items'])) {
                $categoriesList = [['name_en' => 'Menu', 'name_ar' => 'قائمة']];
            }

            foreach ($categoriesList as $cat) {
                $menuCat = MenuCategory::create([
                    'content_source_id' => $contentSource->id,
                    'business_type_id' => $business->business_type_id,
                    'name_en' => $cat['name_en'] ?? null,
                    'name_ar' => $cat['name_ar'] ?? null,
                    'display_order' => $categoryOrder++,
                ]);
                $keyEn = $this->categoryKey($cat['name_en'] ?? '');
                $keyAr = $this->categoryKey($cat['name_ar'] ?? '');
                if ($keyEn !== '') {
                    $categoryNameToId[$keyEn] = $menuCat->id;
                }
                if ($keyAr !== '') {
                    $categoryNameToId[$keyAr] = $menuCat->id;
                }
            }

            $itemOrder = 0;
            foreach ($extracted['items'] as $item) {
                $catName = $item['category'] ?? '';
                $catId = $categoryNameToId[$this->categoryKey($catName)] ?? null;
                if ($catId === null && ! empty($categoryNameToId)) {
                    $catId = reset($categoryNameToId);
                }

                if ($catId === null) {
                    continue;
                }

                $pictureUrl = $item['picture_url'] ?? null;
                if ($pictureUrl !== null && (Str::startsWith($pictureUrl, 'http') || Str::startsWith($pictureUrl, '//'))) {
                    $fullUrl = $this->normalizeUrl(Str::startsWith($pictureUrl, '//') ? 'https:' . $pictureUrl : $pictureUrl);
                    $pictureUrl = $fullUrl !== null ? ($this->downloadAndStoreImage($fullUrl, 'food-images') ?? $fullUrl) : $pictureUrl;
                }

                MenuItem::create([
                    'category_id' => $catId,
                    'name_en' => $item['name_en'] ?? null,
                    'name_ar' => $item['name_ar'] ?? null,
                    'description_en' => $item['description_en'] ?? null,
                    'description_ar' => $item['description_ar'] ?? null,
                    'price' => $item['price'] ?? null,
                    'price_currency' => self::DEFAULT_CURRENCY,
                    'picture_url' => $pictureUrl,
                    'display_order' => $itemOrder++,
                ]);
            }
        });
    }

    private function categoryKey(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $name)));
    }
}
