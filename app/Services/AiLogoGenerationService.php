<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessType;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiLogoGenerationService
{
    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';
    private const IMAGE_TIMEOUT = 90;

    private string $apiKey;

    public function __construct(
        private readonly ImageDownloadService $imageDownloadService,
    ) {
        $this->apiKey = (string) config('services.openai.api_key');
    }

    /**
     * Generates a logo for the business using DALL-E, downloads + compresses to WebP,
     * and stores the path on both the business and its business type.
     */
    public function generateAndStore(Business $business, BusinessType $businessType): void
    {
        $businessName = $business->name_en ?? $business->name_ar ?? 'Restaurant';

        $prompt = sprintf(
            'Design a professional, modern restaurant logo for "%s" (%s).' . "\n\n" .
            'Requirements:' . "\n" .
            '- The logo MUST include the text "%s" as part of the design' . "\n" .
            '- Use professional colors suitable for a %s' . "\n" .
            '- Clean, minimal, and modern design' . "\n" .
            '- Suitable for use on websites, menus, and signage' . "\n" .
            '- White or transparent background' . "\n" .
            '- No extra decorative text, taglines, or slogans' . "\n" .
            '- High quality vector-style illustration' . "\n" .
            '- Square format',
            $businessName,
            $businessType->type_name,
            $businessName,
            $businessType->type_name
        );

        $response = Http::withToken($this->apiKey)
            ->timeout(self::IMAGE_TIMEOUT)
            ->post(self::OPENAI_IMAGE_URL, [
                'model' => 'dall-e-3',
                'prompt' => $prompt,
                'n' => 1,
                'size' => '1024x1024',
            ]);

        if (!$response->successful()) {
            Log::warning('AiLogoGeneration: DALL-E failed', [
                'business_id' => $business->id,
                'error' => $response->json('error.message'),
            ]);

            return;
        }

        $imageUrl = $response->json('data.0.url');

        if (empty($imageUrl)) {
            Log::warning('AiLogoGeneration: no URL returned', ['business_id' => $business->id]);

            return;
        }

        $storedPath = $this->imageDownloadService->downloadAndCompressLogo($imageUrl, $business->id);

        if ($storedPath === null) {
            return;
        }

        $business->update(['logo' => $storedPath]);
        $businessType->update(['logo' => $storedPath]);

        Log::info('AiLogoGeneration: logo stored', [
            'business_id' => $business->id,
            'business_type_id' => $businessType->id,
            'path' => $storedPath,
        ]);
    }
}
