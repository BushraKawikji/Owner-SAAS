<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ContentSource;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MenuDataCompletionService
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';
    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';
    private const CHAT_TIMEOUT = 45;
    private const IMAGE_TIMEOUT = 90;

    private string $apiKey;
    private string $model;

    public function __construct(
        private readonly ImageDownloadService $imageDownloadService,
    ) {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    /**
     * Validates and completes scraped menu data: empty categories, missing item fields, missing images.
     * Only fills missing data; never overwrites existing valid values.
     */
    public function complete(ContentSource $contentSource): void
    {
        $contentSource->load(['business', 'menuCategories.items']);

        $business = $contentSource->business;

        if ($business === null) {
            Log::warning('MenuDataCompletion: content source has no business', ['content_source_id' => $contentSource->id]);

            return;
        }

        $this->completeCategoryNames($contentSource);
        $this->completeCategoriesWithNoItems($contentSource, $business);

        $contentSource->load(['menuCategories.items']);

        $this->completeIncompleteItems($contentSource, $business);
        $this->completeItemImages($contentSource, $business);
    }

    private function completeCategoryNames(ContentSource $contentSource): void
    {
        foreach ($contentSource->menuCategories as $category) {
            $hasEn = filled($category->name_en);
            $hasAr = filled($category->name_ar);

            if ($hasEn && !$hasAr) {
                $category->update(['name_ar' => $this->translateToArabic($category->name_en)]);
            } elseif (!$hasEn && $hasAr) {
                $category->update(['name_en' => $this->translateToEnglish($category->name_ar)]);
            } elseif (!$hasEn && !$hasAr) {
                $fallback = 'Category ' . $category->display_order;
                $category->update(['name_en' => $fallback, 'name_ar' => $fallback]);
            }
        }
    }

    private function completeCategoriesWithNoItems(ContentSource $contentSource, Business $business): void
    {
        foreach ($contentSource->menuCategories as $category) {
            if ($category->items()->count() > 0) {
                continue;
            }

            $categoryNameEn = $category->name_en ?? $category->name_ar ?? 'Food';
            $categoryNameAr = $category->name_ar ?? $category->name_en ?? 'طعام';

            $items = $this->generateItemsForCategory($categoryNameEn, $categoryNameAr, 3);

            if (empty($items)) {
                continue;
            }

            $displayOrder = 0;
            foreach ($items as $itemData) {
                $category->items()->create([
                    'name_en' => $itemData['name_en'] ?? null,
                    'name_ar' => $itemData['name_ar'] ?? null,
                    'description_en' => $itemData['description_en'] ?? null,
                    'description_ar' => $itemData['description_ar'] ?? null,
                    'price' => $itemData['price'] ?? null,
                    'price_currency' => 'SAR',
                    'display_order' => $displayOrder++,
                ]);
            }
        }
    }

    private function completeIncompleteItems(ContentSource $contentSource, Business $business): void
    {
        foreach ($contentSource->menuCategories as $category) {
            foreach ($category->items as $item) {
                $this->completeOneItem($item, $category);
            }
        }
    }

    private function completeOneItem(MenuItem $item, MenuCategory $category): void
    {
        $nameEn = trim((string) $item->name_en);
        $nameAr = trim((string) $item->name_ar);
        $descEn = trim((string) $item->description_en);
        $descAr = trim((string) $item->description_ar);
        $price = $item->price;
        $categoryNameEn = $category->name_en ?? $category->name_ar ?? '';

        $allEmpty = $nameEn === '' && $nameAr === '' && $descEn === '' && $descAr === '' && $price === null;

        if ($allEmpty) {
            $generated = $this->generateSingleItemForCategory($categoryNameEn, $category->name_ar ?? '');
            if ($generated !== null) {
                $item->update([
                    'name_en' => $generated['name_en'],
                    'name_ar' => $generated['name_ar'],
                    'description_en' => $generated['description_en'] ?? null,
                    'description_ar' => $generated['description_ar'] ?? null,
                    'price' => $generated['price'],
                    'price_currency' => $item->price_currency ?? 'SAR',
                ]);
            }

            return;
        }

        $updates = [];

        if ($nameEn !== '' && $nameAr === '') {
            $updates['name_ar'] = $this->translateToArabic($nameEn);
        } elseif ($nameEn === '' && $nameAr !== '') {
            $updates['name_en'] = $this->translateToEnglish($nameAr);
        }

        if (($descEn === '' || $descAr === '') && ($nameEn !== '' || $nameAr !== '')) {
            $itemName = $nameEn ?: $nameAr;
            if ($descEn === '') {
                $updates['description_en'] = $this->generateItemDescription($itemName, 'en');
            }
            if ($descAr === '') {
                $updates['description_ar'] = $this->generateItemDescription($itemName, 'ar');
            }
        }

        if ($price === null && ($nameEn !== '' || $nameAr !== '')) {
            $itemName = $nameEn ?: $nameAr;
            $updates['price'] = $this->suggestPriceForItem($itemName, $categoryNameEn);
            if (!isset($updates['price_currency'])) {
                $updates['price_currency'] = 'SAR';
            }
        }

        if (!empty($updates)) {
            $item->update($updates);
        }
    }

    private function completeItemImages(ContentSource $contentSource, Business $business): void
    {
        foreach ($contentSource->menuCategories as $category) {
            foreach ($category->items as $item) {
                if (filled($item->image)) {
                    continue;
                }

                $imagePath = $this->generateAndStoreItemImage(
                    $item->name_en ?? $item->name_ar ?? 'food dish',
                    $business->id,
                    $category->id
                );

                if ($imagePath !== null) {
                    $item->update(['image' => $imagePath]);
                }
            }
        }
    }

    private function translateToArabic(string $text): ?string
    {
        $data = $this->callChatJson(
            'Translate the following restaurant menu item or category name to Arabic (Saudi). Reply only with JSON: {"name_ar": "..."}. No other text.',
            'Translate to Arabic: ' . $text,
            80
        );

        return isset($data['name_ar']) && is_string($data['name_ar']) ? trim($data['name_ar']) : null;
    }

    private function translateToEnglish(string $text): ?string
    {
        $data = $this->callChatJson(
            'Translate the following restaurant menu item or category name to English. Reply only with JSON: {"name_en": "..."}. No other text.',
            'Translate to English: ' . $text,
            80
        );

        return isset($data['name_en']) && is_string($data['name_en']) ? trim($data['name_en']) : null;
    }

    private function generateItemDescription(string $itemName, string $language): ?string
    {
        $key = $language === 'ar' ? 'description_ar' : 'description_en';
        $data = $this->callChatJson(
            'Generate a single short, realistic food description (1-2 sentences) for a restaurant menu item. Language: ' . $language . '. Reply only with JSON: {"' . $key . '": "..."}.',
            'Description for: ' . $itemName,
            150
        );

        return isset($data[$key]) && is_string($data[$key]) ? trim($data[$key]) : null;
    }

    private function suggestPriceForItem(string $itemName, string $categoryName): ?float
    {
        $data = $this->callChatJson(
            'Suggest a reasonable price in SAR for this Saudi restaurant menu item. Consider category. Reply only with JSON: {"price": number}. Pricing: Coffee 12-35, Sandwiches 15-30, Main dishes 25-60, Desserts 10-35, Beverages 5-20.',
            'Item: ' . $itemName . ', Category: ' . $categoryName,
            30
        );

        if (!isset($data['price']) || !is_numeric($data['price'])) {
            return null;
        }

        $price = (float) $data['price'];

        return $price > 0 && $price < 1000 ? round($price, 2) : null;
    }

    /**
     * @return array{name_en: string, name_ar: string, description_en?: string, description_ar?: string, price: float}|null
     */
    private function generateSingleItemForCategory(string $categoryNameEn, string $categoryNameAr): ?array
    {
        $data = $this->callChatJson(
            'Generate ONE realistic menu item for this Saudi restaurant category. Reply only with JSON: {"name_en": "...", "name_ar": "...", "description_en": "...", "description_ar": "...", "price": number}. No alcohol, halal only. Price in SAR (realistic for Saudi market).',
            'Category: ' . $categoryNameEn . ' / ' . $categoryNameAr,
            200
        );

        if (empty($data['name_en']) && empty($data['name_ar'])) {
            return null;
        }

        $price = isset($data['price']) && is_numeric($data['price']) ? (float) $data['price'] : 25.0;
        $price = $price > 0 && $price < 1000 ? round($price, 2) : 25.0;

        return [
            'name_en' => $data['name_en'] ?? $data['name_ar'] ?? 'Item',
            'name_ar' => $data['name_ar'] ?? $data['name_en'] ?? 'صنف',
            'description_en' => $data['description_en'] ?? null,
            'description_ar' => $data['description_ar'] ?? null,
            'price' => $price,
        ];
    }

    /**
     * @return array<int, array{name_en: string, name_ar: string, description_en?: string, description_ar?: string, price: float}>
     */
    private function generateItemsForCategory(string $categoryNameEn, string $categoryNameAr, int $count): array
    {
        $data = $this->callChatJson(
            sprintf(
                'Generate exactly %d realistic menu items for this Saudi restaurant category. Category EN: %s, AR: %s. Reply only with JSON: {"items": [{"name_en":"...", "name_ar":"...", "description_en":"...", "description_ar":"...", "price": number}, ...]}. No emojis. No alcohol. Prices in SAR. Coffee 12-35, Sandwiches 15-30, Mains 25-60, Desserts 10-35, Drinks 5-20.',
                $count,
                $categoryNameEn,
                $categoryNameAr
            ),
            'Category: ' . $categoryNameEn . ' / ' . $categoryNameAr,
            800
        );

        $items = $data['items'] ?? [];

        if (!is_array($items)) {
            return [];
        }

        $result = [];

        foreach (array_slice($items, 0, $count) as $row) {
            if (empty($row['name_en']) && empty($row['name_ar'])) {
                continue;
            }

            $price = isset($row['price']) && is_numeric($row['price']) ? (float) $row['price'] : 25.0;
            $price = $price > 0 && $price < 1000 ? round($price, 2) : 25.0;

            $result[] = [
                'name_en' => $row['name_en'] ?? $row['name_ar'] ?? 'Item',
                'name_ar' => $row['name_ar'] ?? $row['name_en'] ?? 'صنف',
                'description_en' => $row['description_en'] ?? null,
                'description_ar' => $row['description_ar'] ?? null,
                'price' => $price,
            ];
        }

        return $result;
    }

    private function generateAndStoreItemImage(string $itemName, int $businessId, int $categoryId): ?string
    {
        $prompt = sprintf(
            'Ultra realistic food photography of "%s". Professional restaurant menu photo, top-down or 45-degree angle, clean background, beautiful plating, soft lighting, photorealistic, no text or logos, square format.',
            $itemName
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::IMAGE_TIMEOUT)
                ->post(self::OPENAI_IMAGE_URL, [
                    'model' => 'dall-e-3',
                    'prompt' => $prompt,
                    'n' => 1,
                    'size' => '1024x1024',
                ]);

            if (!$response->successful()) {
                return null;
            }

            $imageUrl = $response->json('data.0.url');

            if (empty($imageUrl)) {
                return null;
            }

            return $this->imageDownloadService->downloadAndCompressItemImage($imageUrl, $businessId, $categoryId);
        } catch (\Throwable $e) {
            Log::debug('MenuDataCompletion: item image failed', ['item' => $itemName, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function callChatJson(string $system, string $userContent, int $maxTokens): ?array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::CHAT_TIMEOUT)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $userContent],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => $maxTokens,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (!$response->successful()) {
                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = is_string($content) ? json_decode($content, true) : null;

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            Log::debug('MenuDataCompletion: chat failed', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
