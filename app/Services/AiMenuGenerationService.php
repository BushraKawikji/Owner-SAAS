<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessType;
use App\Models\ContentSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiMenuGenerationService
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';
    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';
    private const CHAT_TIMEOUT = 60;
    private const IMAGE_TIMEOUT = 90;

    private const MIN_CATEGORIES = 4;
    private const MAX_CATEGORIES = 6;
    private const MIN_ITEMS = 10;
    private const MAX_ITEMS = 15;

    private string $apiKey;
    private string $model;

    public function __construct(
        private readonly ImageDownloadService $imageDownloadService,
    ) {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    /**
     * Generates a full AI menu (categories + items + images) for a new business type
     * and persists it to the database.
     */
    public function generateForBusinessType(Business $business, BusinessType $businessType): ?ContentSource
    {
        $menuData = $this->generateMenuStructure($businessType);

        if ($menuData === null) {
            return null;
        }

        return $this->persistMenu($business, $businessType, $menuData);
    }

    /**
     * @return array{categories: array<int, array{name_en: string, name_ar: string, items: array}>}|null
     */
    private function generateMenuStructure(BusinessType $businessType): ?array
    {
        $prompt = sprintf(
            'Generate a realistic restaurant menu for a "%s" in Saudi Arabia.' . "\n\n" .
            'Requirements:' . "\n" .
            '- Generate %d to %d food categories' . "\n" .
            '- Generate %d to %d total menu items distributed across the categories' . "\n" .
            '- Each category needs: name_en (English), name_ar (Arabic)' . "\n" .
            '- Each item needs: name_en, name_ar, description_en, description_ar, price (number in SAR)' . "\n" .
            '- Category and item names must NOT include emojis' . "\n\n" .
            'Pricing guidelines (SAR):' . "\n" .
            '- Coffee: 12-35' . "\n" .
            '- Sandwiches: 15-30' . "\n" .
            '- Main dishes: 25-60' . "\n" .
            '- Desserts: 10-35' . "\n" .
            '- Beverages: 5-20' . "\n\n" .
            'Cultural constraints:' . "\n" .
            '- No alcohol or haram ingredients' . "\n" .
            '- Reflect realistic Saudi restaurant offerings' . "\n\n" .
            'Reply with ONLY a JSON object:' . "\n" .
            '{"categories": [{"name_en": "...", "name_ar": "...", "items": [{"name_en": "...", "name_ar": "...", "description_en": "...", "description_ar": "...", "price": 25.0}]}]}',
            $businessType->type_name,
            self::MIN_CATEGORIES,
            self::MAX_CATEGORIES,
            self::MIN_ITEMS,
            self::MAX_ITEMS
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::CHAT_TIMEOUT)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a Saudi restaurant menu expert. Generate realistic, culturally appropriate menus. Reply only with the JSON object.',
                        ],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.5,
                    'max_tokens' => 4000,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (!$response->successful()) {
                Log::warning('AiMenuGeneration: API error', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);

                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = is_string($content) ? json_decode($content, true) : null;

            if (!is_array($decoded) || empty($decoded['categories'])) {
                Log::warning('AiMenuGeneration: invalid response', ['content' => $content]);

                return null;
            }

            return $decoded;
        } catch (\Throwable $e) {
            Log::warning('AiMenuGeneration: exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function persistMenu(Business $business, BusinessType $businessType, array $menuData): ContentSource
    {
        return DB::transaction(function () use ($business, $businessType, $menuData) {
            $contentSource = $business->contentSources()->create([
                'source_type' => 'ai_generated',
                'source_url' => null,
                'is_found' => true,
            ]);

            $categories = $menuData['categories'] ?? [];

            foreach ($categories as $index => $categoryData) {
                $category = $contentSource->menuCategories()->create([
                    'business_type_id' => $businessType->id,
                    'name_en' => $categoryData['name_en'] ?? null,
                    'name_ar' => $categoryData['name_ar'] ?? null,
                    'display_order' => $index,
                ]);

                $items = [];
                foreach ($categoryData['items'] ?? [] as $itemIndex => $itemData) {
                    $items[] = [
                        'category_id' => $category->id,
                        'name_en' => $itemData['name_en'] ?? null,
                        'name_ar' => $itemData['name_ar'] ?? null,
                        'description_en' => $itemData['description_en'] ?? null,
                        'description_ar' => $itemData['description_ar'] ?? null,
                        'price' => $itemData['price'] ?? null,
                        'price_currency' => 'SAR',
                        'image' => null,
                        'display_order' => $itemIndex,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($items)) {
                    $category->items()->insert($items);
                }
            }

            return $contentSource->load(['menuCategories.items']);
        });
    }

    /**
     * Generates and stores images for all menu items that don't have one yet.
     * Called after the menu structure is persisted.
     */
    public function generateItemImages(Business $business, ContentSource $contentSource): void
    {
        $categories = $contentSource->menuCategories()->with('items')->get();

        foreach ($categories as $category) {
            foreach ($category->items as $item) {
                if (!empty($item->image)) {
                    continue;
                }

                $imagePath = $this->generateItemImage($item, $business->id, $category->id);

                if ($imagePath !== null) {
                    $item->update(['image' => $imagePath]);
                }
            }
        }
    }

    private function generateItemImage(mixed $item, int $businessId, int $categoryId): ?string
    {
        $itemName = $item->name_en ?? $item->name_ar ?? 'food dish';

        $prompt = sprintf(
            'Ultra realistic food photography of "%s".' . "\n\n" .
            'Style:' . "\n" .
            '- Professional restaurant menu photo' . "\n" .
            '- Top-down or 45-degree angle' . "\n" .
            '- Clean white or neutral background' . "\n" .
            '- Beautiful plating on a restaurant plate' . "\n" .
            '- Soft natural lighting' . "\n" .
            '- Photorealistic DSLR quality' . "\n" .
            '- No text, no watermarks, no logos' . "\n" .
            '- Square format, centered composition',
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
                Log::warning('AiMenuGeneration: item image failed', [
                    'item_id' => $item->id,
                    'error' => $response->json('error.message'),
                ]);

                return null;
            }

            $imageUrl = $response->json('data.0.url');

            if (empty($imageUrl)) {
                return null;
            }

            return $this->imageDownloadService->downloadAndCompressItemImage($imageUrl, $businessId, $categoryId);
        } catch (\Throwable $e) {
            Log::warning('AiMenuGeneration: item image exception', [
                'item_id' => $item->id,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Copies the menu template from an existing business type to a new business.
     * Creates a new ContentSource and duplicates all categories + items.
     */
    public function copyMenuFromType(Business $business, BusinessType $businessType): ?ContentSource
    {
        $templateCategories = $businessType->menuCategories()
            ->with('items')
            ->orderBy('display_order')
            ->get();

        if ($templateCategories->isEmpty()) {
            Log::warning('AiMenuGeneration: no template menu found for type', [
                'business_id' => $business->id,
                'type_id' => $businessType->id,
            ]);

            return null;
        }

        return DB::transaction(function () use ($business, $businessType, $templateCategories) {
            $contentSource = $business->contentSources()->create([
                'source_type' => 'ai_generated',
                'source_url' => null,
                'is_found' => true,
            ]);

            foreach ($templateCategories as $templateCategory) {
                $category = $contentSource->menuCategories()->create([
                    'business_type_id' => $businessType->id,
                    'name_en' => $templateCategory->name_en,
                    'name_ar' => $templateCategory->name_ar,
                    'display_order' => $templateCategory->display_order,
                ]);

                $items = [];
                foreach ($templateCategory->items as $templateItem) {
                    $items[] = [
                        'category_id' => $category->id,
                        'name_en' => $templateItem->name_en,
                        'name_ar' => $templateItem->name_ar,
                        'description_en' => $templateItem->description_en,
                        'description_ar' => $templateItem->description_ar,
                        'price' => $templateItem->price,
                        'price_currency' => $templateItem->price_currency ?? 'SAR',
                        'image' => $templateItem->image,
                        'display_order' => $templateItem->display_order,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($items)) {
                    $category->items()->insert($items);
                }
            }

            return $contentSource->load(['menuCategories.items']);
        });
    }
}
