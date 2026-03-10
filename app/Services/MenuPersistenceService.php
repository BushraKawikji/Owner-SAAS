<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ContentSource;
use Illuminate\Support\Facades\DB;

class MenuPersistenceService
{
    public function __construct(
        private readonly ImageDownloadService $imageDownloadService,
    ) {}

    public function persist(Business $business, array $scraperResponse, string $sourceType): ContentSource
    {
        return DB::transaction(function () use ($business, $scraperResponse, $sourceType) {
            $contentSource = $this->createContentSource($business, $scraperResponse, $sourceType);
            $this->storeBusinessLogo($business, $scraperResponse);
            $this->createCategoriesWithItems($contentSource, $business->id, $scraperResponse['categories'] ?? []);

            return $contentSource->load(['menuCategories.items']);
        });
    }

    private function createContentSource(Business $business, array $scraperResponse, string $sourceType): ContentSource
    {
        return $business->contentSources()->create([
            'source_type' => $sourceType,
            'source_url' => $scraperResponse['source_url'] ?? null,
            'is_found' => !empty($scraperResponse['categories']),
        ]);
    }

    private function storeBusinessLogo(Business $business, array $scraperResponse): void
    {
        $logoUrl = $scraperResponse['logo_url'] ?? null;

        if (!$logoUrl) {
            return;
        }

        $localPath = $this->imageDownloadService->downloadAndCompressLogo($logoUrl, $business->id);

        if ($localPath) {
            $business->update(['logo' => $localPath]);
        }
    }

    private function createCategoriesWithItems(ContentSource $contentSource, int $businessId, array $categories): void
    {
        foreach ($categories as $categoryData) {
            $category = $contentSource->menuCategories()->create([
                'name_en' => $categoryData['name_en'] ?? null,
                'name_ar' => $categoryData['name_ar'] ?? null,
                'display_order' => $categoryData['display_order'] ?? 0,
            ]);

            $items = [];
            foreach ($categoryData['items'] ?? [] as $item) {
                $imagePath = $this->downloadItemImage($item['image_url'] ?? null, $businessId, $category->id);

                $items[] = [
                    'category_id' => $category->id,
                    'name_en' => $item['name_en'] ?? null,
                    'name_ar' => $item['name_ar'] ?? null,
                    'description_en' => $item['description_en'] ?? null,
                    'description_ar' => $item['description_ar'] ?? null,
                    'price' => $item['price'] ?? null,
                    'image' => $imagePath,
                    'display_order' => $item['display_order'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!empty($items)) {
                $category->items()->insert($items);
            }
        }
    }

    private function downloadItemImage(?string $imageUrl, int $businessId, int $categoryId): ?string
    {
        if (!$imageUrl) {
            return null;
        }

        return $this->imageDownloadService->downloadAndCompressItemImage($imageUrl, $businessId, $categoryId);
    }
}
