<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessType;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI content generation when no HS links and no official website exist.
 * Matches or creates business type, then generates menu structure, logo, and item images via OpenAI;
 * delegates logo/item image generation and persistence to MenuScraperService.
 */
class AiContentGenerationService
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';

    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';

    private const OPENAI_TIMEOUT_SECONDS = 55;

    /** Delay between AI image generations to avoid exceeding 1 minute. */
    private const IMAGE_DELAY_SECONDS = 2;

    /** Max menu items to generate images for (keep total image time reasonable). */
    private const MAX_ITEM_IMAGES = 20;

    private string $apiKey;

    private string $model;

    private MenuScraperService $menuScraperService;

    public function __construct(MenuScraperService $menuScraperService)
    {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model = (string) config('services.openai.responses_model', 'gpt-4o');
        $this->menuScraperService = $menuScraperService;
    }

    /**
     * When no HS links and no official website: match or create business type, then generate menu + logo + item images via AI.
     * 1) JSON of all business type names + primary/secondary categories → OpenAI matches to one type or not.
     * 2) If match: set business_type_id, generate logo, store path, stop.
     * 3) If no match: create new BusinessType from primary/secondary, set business_type_id, continue.
     * 4) Generate menu structure (categories + items), generate logo and item images (one request at a time with delay), persist all.
     */
    public function extractWhenNoLinks(Business $business): bool
    {
        $typeNamesJson = $this->getAllBusinessTypeNamesJson();
        $primaryEn = $business->primary_category_en ?? '';
        $primaryAr = $business->primary_category_ar ?? '';
        $secondaryEn = $business->secondary_category_en ?? '';
        $secondaryAr = $business->secondary_category_ar ?? '';

        $matchedType = $this->matchBusinessTypeWithOpenAi($typeNamesJson, $primaryEn, $primaryAr, $secondaryEn, $secondaryAr);
        if ($matchedType !== null) {
            $business->business_type_id = $matchedType->id;
            $business->save();
            $logoPath = $this->menuScraperService->generateLogoWithAi($business);
            if ($logoPath !== null) {
                $business->logo = $logoPath;
                $business->save();
            }
            Log::info('AiContentGeneration: matched existing business type, logo generated, stopping', [
                'business_id' => $business->id,
                'business_type_id' => $matchedType->id,
            ]);

            return true;
        }

        $newType = $this->createBusinessTypeFromCategories($primaryEn, $primaryAr, $secondaryEn, $secondaryAr);
        $business->business_type_id = $newType->id;
        $business->save();
        $business->load('businessType');
        Log::info('AiContentGeneration: created new business type', [
            'business_id' => $business->id,
            'business_type_id' => $newType->id,
            'type_name' => $newType->type_name,
        ]);

        $menuStructure = $this->generateMenuStructure($business);
        if (empty($menuStructure['categories']) && empty($menuStructure['items'])) {
            Log::warning('AiContentGeneration: no menu structure generated', ['business_id' => $business->id]);

            return true;
        }

        $logoPath = $this->menuScraperService->generateLogoWithAi($business);
        $itemsWithPictures = $this->generateItemImages($menuStructure['items']);
        $extracted = [
            'categories' => $menuStructure['categories'],
            'items' => $itemsWithPictures,
            'logo_url' => $logoPath,
            'cover_url' => null,
        ];
        $this->menuScraperService->persistContent($business, '', 'ai_generated', $extracted);
        $business->logo = $logoPath ?? $business->logo;
        $business->save();
        Log::info('AiContentGeneration: menu and logo persisted', ['business_id' => $business->id]);

        return true;
    }

    /**
     * JSON array of all business type names from database.
     */
    private function getAllBusinessTypeNamesJson(): string
    {
        $names = BusinessType::orderBy('id')->pluck('type_name')->map(fn ($n) => (string) $n)->values()->all();

        return json_encode($names);
    }

    /**
     * Ask OpenAI to match primary/secondary categories to one existing business type. Returns the type or null.
     */
    private function matchBusinessTypeWithOpenAi(
        string $typeNamesJson,
        string $primaryEn,
        string $primaryAr,
        string $secondaryEn,
        string $secondaryAr
    ): ?BusinessType {
        $prompt = sprintf(
            'Given this list of existing business type names (JSON array): %s. ' .
            'And this business primary category (en: "%s", ar: "%s") and secondary category (en: "%s", ar: "%s"). ' .
            'If in context and logic the primary and secondary match exactly one of the existing types, return that type name. ' .
            'Reply with ONLY a JSON object: {"matched": true, "type_name": "exact name from the list"} or {"matched": false}. No other text.',
            $typeNamesJson,
            $primaryEn,
            $primaryAr,
            $secondaryEn,
            $secondaryAr
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::OPENAI_TIMEOUT_SECONDS)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You match business categories to a single existing business type name. Reply only with the JSON object.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0,
                    'max_tokens' => 200,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('choices.0.message.content');
            $data = is_string($text) ? json_decode($text, true) : $text;
            if (! is_array($data) || empty($data['matched']) || empty($data['type_name'])) {
                return null;
            }

            $typeName = trim((string) $data['type_name']);
            $type = BusinessType::where('type_name', $typeName)->first();

            return $type;
        } catch (\Throwable $e) {
            Log::debug('AiContentGeneration: match business type failed', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Create a new BusinessType using primary/secondary categories; OpenAI suggests a single type_name.
     */
    private function createBusinessTypeFromCategories(
        string $primaryEn,
        string $primaryAr,
        string $secondaryEn,
        string $secondaryAr
    ): BusinessType {
        $prompt = sprintf(
            'Given primary category (en: "%s", ar: "%s") and secondary (en: "%s", ar: "%s"), suggest a single short business type name in English (e.g. "Cafe", "Restaurant", "Bakery"). ' .
            'Reply with ONLY a JSON object: {"type_name": "YourSuggestedName"}. No other text.',
            $primaryEn,
            $primaryAr,
            $secondaryEn,
            $secondaryAr
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::OPENAI_TIMEOUT_SECONDS)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You suggest a single business type name. Reply only with the JSON object.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 100,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if ($response->successful()) {
                $text = $response->json('choices.0.message.content');
                $data = is_string($text) ? json_decode($text, true) : $text;
                if (is_array($data) && ! empty($data['type_name'])) {
                    $name = trim((string) $data['type_name']);
                    if ($name !== '') {
                        return BusinessType::create(['type_name' => $name]);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::debug('AiContentGeneration: create business type failed', ['message' => $e->getMessage()]);
        }

        $fallback = $primaryEn ?: $primaryAr ?: 'General';

        return BusinessType::create(['type_name' => $fallback]);
    }

    /**
     * Generate menu structure (categories + items with name, description, price) via OpenAI. No images yet.
     *
     * @return array{categories: array<int, array{name_en: string, name_ar: string}>, items: array<int, array{name_en: ?string, name_ar: ?string, description_en: ?string, description_ar: ?string, price: ?float, category: ?string}>}
     */
    private function generateMenuStructure(Business $business): array
    {
        $nameEn = $business->name_en ?? '';
        $nameAr = $business->name_ar ?? $nameEn;
        $typeName = $business->businessType?->type_name ?? 'Restaurant';
        $primaryEn = $business->primary_category_en ?? '';
        $primaryAr = $business->primary_category_ar ?? '';
        $secondaryEn = $business->secondary_category_en ?? '';
        $secondaryAr = $business->secondary_category_ar ?? '';

        $prompt = sprintf(
            'Restaurant name: "%s" (Arabic: "%s"). Business type: "%s". Primary category: "%s" / "%s". Secondary: "%s" / "%s". ' .
            'Generate a realistic menu with 2-4 categories and 3-8 items per category. ' .
            'Each item: name_en, name_ar, description_en, description_ar, price (number in SAR), category (category name for grouping). ' .
            'Reply with ONLY valid JSON: {"categories":[{"name_en":"","name_ar":""}],"items":[{"name_en","name_ar","description_en","description_ar","price","category"}]}. No picture_url. Use null for missing optional fields.',
            $nameEn,
            $nameAr,
            $typeName,
            $primaryEn,
            $primaryAr,
            $secondaryEn,
            $secondaryAr
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::OPENAI_TIMEOUT_SECONDS)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You generate a structured restaurant menu. Reply only with valid JSON.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 4000,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                return ['categories' => [], 'items' => []];
            }

            $text = $response->json('choices.0.message.content');
            $data = is_string($text) ? json_decode($text, true) : $text;
            if (! is_array($data)) {
                return ['categories' => [], 'items' => []];
            }

            $categories = [];
            foreach ($data['categories'] ?? [] as $c) {
                $categories[] = [
                    'name_en' => $c['name_en'] ?? $c['nameEn'] ?? null,
                    'name_ar' => $c['name_ar'] ?? $c['nameAr'] ?? null,
                ];
            }
            $items = $this->menuScraperService->normalizeItemKeys($data['items'] ?? []);

            return ['categories' => $categories, 'items' => $items];
        } catch (\Throwable $e) {
            Log::warning('AiContentGeneration: generate menu structure failed', ['message' => $e->getMessage()]);

            return ['categories' => [], 'items' => []];
        }
    }

    /**
     * Generate item images one at a time with delay; attach paths to items. Caps count to avoid exceeding ~1 min.
     *
     * @param array<int, array> $items
     * @return array<int, array>
     */
    private function generateItemImages(array $items): array
    {
        $filled = [];
        $count = 0;
        foreach ($items as $item) {
            $pictureUrl = $item['picture_url'] ?? $item['imageUrl'] ?? null;
            if ($pictureUrl !== null && $pictureUrl !== '') {
                $filled[] = $item;
                continue;
            }
            if ($count >= self::MAX_ITEM_IMAGES) {
                $filled[] = $item;
                continue;
            }
            $path = $this->menuScraperService->generateItemImage($item);
            $item['picture_url'] = $path;
            $filled[] = $item;
            $count++;
            sleep(self::IMAGE_DELAY_SECONDS);
        }

        return $filled;
    }
}
