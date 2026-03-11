<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessType;
use Illuminate\Support\Facades\Log;

class AiContentGenerationService
{
    public function __construct(
        private readonly AiBusinessTypeMatcherService $typeMatcherService,
        private readonly AiLogoGenerationService $logoService,
        private readonly AiMenuGenerationService $menuService,
        private readonly BrandGenerationService $brandService,
    ) {}

    /**
     * Full AI pipeline for businesses without a HungerStation link.
     *
     * Flow:
     *  1. Determine business type (match existing or create new)
     *  2. If matched → copy existing menu template
     *  3. If new type → generate logo → brand assets → generate menu + images
     */
    public function generateContent(Business $business): bool
    {
        Log::info('AiContentGeneration: starting pipeline', ['business_id' => $business->id]);

        $businessType = $this->typeMatcherService->resolveBusinessType($business);
        $business->update(['business_type_id' => $businessType->id]);
        $business->refresh();

        $isExistingType = $this->typeHasMenu($businessType);

        if ($isExistingType) {
            return $this->handleExistingType($business, $businessType);
        }

        return $this->handleNewType($business, $businessType);
    }

    private function typeHasMenu(BusinessType $businessType): bool
    {
        return $businessType->menuCategories()->whereHas('items')->exists();
    }

    /**
     * Business matched an existing type that already has a menu template.
     * Copy the menu, then copy/reuse the type's logo, then generate brand assets.
     */
    private function handleExistingType(Business $business, BusinessType $businessType): bool
    {
        Log::info('AiContentGeneration: using existing type template', [
            'business_id' => $business->id,
            'type_id' => $businessType->id,
            'type_name' => $businessType->type_name,
        ]);

        $contentSource = $this->menuService->copyMenuFromType($business, $businessType);

        if ($contentSource === null) {
            Log::warning('AiContentGeneration: failed to copy menu from type', [
                'business_id' => $business->id,
                'type_id' => $businessType->id,
            ]);

            return false;
        }

        $this->reuseOrGenerateLogo($business, $businessType);
        $this->generateBrandAssets($business);

        Log::info('AiContentGeneration: existing type pipeline complete', ['business_id' => $business->id]);

        return true;
    }

    /**
     * Brand-new business type — full generation pipeline:
     * Logo → Brand colors → Brand assets → Menu structure → Menu item images
     */
    private function handleNewType(Business $business, BusinessType $businessType): bool
    {
        Log::info('AiContentGeneration: generating for new type', [
            'business_id' => $business->id,
            'type_id' => $businessType->id,
            'type_name' => $businessType->type_name,
        ]);

        $this->logoService->generateAndStore($business, $businessType);
        $business->refresh();

        $this->generateBrandAssets($business);

        $contentSource = $this->menuService->generateForBusinessType($business, $businessType);

        if ($contentSource === null) {
            Log::warning('AiContentGeneration: menu generation failed', ['business_id' => $business->id]);

            return false;
        }

        $this->menuService->generateItemImages($business, $contentSource);

        Log::info('AiContentGeneration: new type pipeline complete', ['business_id' => $business->id]);

        return true;
    }

    private function reuseOrGenerateLogo(Business $business, BusinessType $businessType): void
    {
        if (filled($business->logo)) {
            return;
        }

        if (filled($businessType->logo)) {
            $business->update(['logo' => $businessType->logo]);

            return;
        }

        $this->logoService->generateAndStore($business, $businessType);
        $business->refresh();
    }

    private function generateBrandAssets(Business $business): void
    {
        $this->brandService->generate($business);
        $business->refresh();
    }
}
