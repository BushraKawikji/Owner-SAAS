<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BrandGenerationService
{
    private const OPENAI_CHAT_URL  = 'https://api.openai.com/v1/chat/completions';
    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';
    private const CHAT_TIMEOUT     = 55;
    private const IMAGE_TIMEOUT    = 60;

    private string $apiKey;
    private string $model;

    public function __construct(
        private readonly ImageDownloadService $imageDownloadService,
    ) {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model  = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    public function generate(Business $business): void
    {
        $this->generateAuthorityHeadline($business);
        $this->generateEmotionalSentence($business);
        $this->generateHeroImage($business);

        $business->refresh();
        $this->extractBrandColors($business);
    }

    public function generateAuthorityHeadline(Business $business): void
    {
        $prompt = sprintf(
            'Generate a short authority headline for a business. ' .
                'Structure: "Best [Business Type] in [City]". ' .
                'Primary category: "%s" (Arabic: "%s"), secondary: "%s" (Arabic: "%s"). City: "%s" (Arabic: "%s"). ' .
                'Examples: "Best Shawarma in Riyadh", "Best Italian Food in Jeddah", "Best Coffee in Khobar". ' .
                'Reply with ONLY: {"authority_headline_en": "...", "authority_headline_ar": "..."}',
            $business->primary_category_en ?? '',
            $business->primary_category_ar ?? '',
            $business->secondary_category_en ?? '',
            $business->secondary_category_ar ?? '',
            $business->city_en ?? '',
            $business->city_ar ?? ''
        );

        $data = $this->callChatApi(
            system: 'You generate authority headlines in English and Arabic. Reply only with the JSON object.',
            prompt: $prompt,
            maxTokens: 200,
            context: 'generateAuthorityHeadline'
        );

        if ($data === null) {
            return;
        }

        $business->update([
            'authority_headline_en' => filled($data['authority_headline_en'] ?? '') ? trim($data['authority_headline_en']) : null,
            'authority_headline_ar' => filled($data['authority_headline_ar'] ?? '') ? trim($data['authority_headline_ar']) : null,
        ]);
    }

    public function generateEmotionalSentence(Business $business): void
    {

        $prompt = sprintf(
            'Generate a short quality-based emotional sentence for this business. ' .
                'Primary category: "%s" (Arabic: "%s"), secondary: "%s" (Arabic: "%s"). City: "%s" (Arabic: "%s"). ' .
                'Examples: ' .
                '"Serving authentic shawarma made with fresh ingredients and bold flavors." ' .
                '"Inspired by traditional Italian flavors, crafted with passion in the heart of Jeddah." ' .
                'Reply with ONLY: {"emotional_sentence_en": "...", "emotional_sentence_ar": "..."}.',
            $business->primary_category_en ?? '',
            $business->primary_category_ar ?? '',
            $business->secondary_category_en ?? '',
            $business->secondary_category_ar ?? '',
            $business->city_en ?? '',
            $business->city_ar ?? ''
        );

        $data = $this->callChatApi(
            system: 'You generate short emotional brand sentences in English and Arabic. Reply only with the JSON object.',
            prompt: $prompt,
            maxTokens: 300,
            context: 'generateEmotionalSentence'
        );

        if ($data === null) {
            return;
        }

        $business->update([
            'emotional_sentence_en' => filled($data['emotional_sentence_en'] ?? '') ? trim($data['emotional_sentence_en']) : null,
            'emotional_sentence_ar' => filled($data['emotional_sentence_ar'] ?? '') ? trim($data['emotional_sentence_ar']) : null,
        ]);
    }

    /**
     * Generates a unique hero image for this specific business via DALL-E 3.
     * The image is downloaded, compressed to WebP at 80%, and stored per-business.
     */
    public function generateHeroImage(Business $business): void
    {
        $foodTypes = implode(', ', array_filter([
            $business->primary_category_en,
            $business->secondary_category_en,
        ]));

        $businessName = $business->name_en ?? $business->name_ar ?? 'Restaurant';

        $prompt = sprintf(
            'Ultra realistic editorial food photography hero image for a restaurant website.' . "\n\n" .
            'Restaurant name: "%s".' . "\n" .
            'Food type: %s.' . "\n\n" .
            'Create a photorealistic top-down flat lay composition of beautifully plated dishes that represent this specific restaurant\'s cuisine.' . "\n" .
            'Arrange plates, bowls, and ingredients mainly around the edges of the frame, leaving a large clean negative space in the center for website hero content.' . "\n\n" .
            'Style and composition:' . "\n" .
            '- professional restaurant food photography' . "\n" .
            '- authentic textures and natural colors' . "\n" .
            '- elegant plating and high-end presentation' . "\n" .
            '- neutral stone or wooden table background' . "\n" .
            '- minimal props' . "\n" .
            '- High-quality, wide-format photography' . "\n" .
            '- clean modern layout suitable for a website hero section' . "\n\n" .
            'Lighting:' . "\n" .
            '- soft natural daylight' . "\n" .
            '- subtle shadows' . "\n" .
            '- realistic DSLR photography look' . "\n" .
            '- 50mm lens style depth and detail' . "\n\n" .
            'The image must look like a real professional food photoshoot, not AI-generated.' . "\n\n" .
            'Constraints:' . "\n" .
            '- no text, no logos, no watermark, no typography, no UI elements' . "\n\n" .
            'Wide cinematic composition for a website hero banner.',
            $businessName,
            $foodTypes ?: 'restaurant cuisine'
        );

        $response = Http::withToken($this->apiKey)
            ->timeout(self::IMAGE_TIMEOUT)
            ->post(self::OPENAI_IMAGE_URL, [
                'model'  => 'dall-e-3',
                'prompt' => $prompt,
                'n'      => 1,
                'size'   => '1792x1024',
            ]);

        if (!$response->successful()) {
            Log::warning('BrandGeneration: generateHeroImage failed', [
                'business_id' => $business->id,
                'error'       => $response->json('error.message'),
            ]);

            return;
        }

        $imageUrl = $response->json('data.0.url');

        if (empty($imageUrl)) {
            Log::warning('BrandGeneration: generateHeroImage returned no URL', [
                'business_id' => $business->id,
            ]);

            return;
        }

        $storedPath = $this->imageDownloadService->downloadAndCompressHeroImage($imageUrl, $business->id);

        if ($storedPath !== null) {
            $business->update(['hero_img' => $storedPath]);
        }
    }

    /**
     * Calls the OpenAI Chat API and returns the decoded JSON response, or null on failure.
     *
     * @return array<string, mixed>|null
     */
    private function callChatApi(string $system, string $prompt, int $maxTokens, string $context): ?array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::CHAT_TIMEOUT)
                ->post(self::OPENAI_CHAT_URL, [
                    'model'           => $this->model,
                    'messages'        => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user',   'content' => $prompt],
                    ],
                    'temperature'     => 0.3,
                    'max_tokens'      => $maxTokens,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::warning("BrandGeneration: {$context} API error", [
                    'status' => $response->status(),
                    'error'  => $response->json('error.message'),
                ]);
                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = is_string($content) ? json_decode($content, true) : null;

            if (! is_array($decoded)) {
                Log::warning("BrandGeneration: {$context} invalid JSON response", ['content' => $content]);
                return null;
            }

            return $decoded;
        } catch (\Throwable $e) {
            Log::warning("BrandGeneration: {$context} exception", ['message' => $e->getMessage()]);
            return null;
        }
    }

    public function extractBrandColors(Business $business): void
    {
        if (empty($business->logo)) {
            Log::warning('BrandGeneration: extractBrandColors — no logo found', ['business_id' => $business->id]);
            return;
        }

        if (!Storage::disk('public')->exists($business->logo)) {
            Log::warning('BrandGeneration: extractBrandColors — logo file not found', [
                'business_id' => $business->id,
                'path'        => $business->logo,
            ]);
            return;
        }

        $image = imagecreatefromstring(Storage::disk('public')->get($business->logo));

        if ($image === false) {
            Log::warning('BrandGeneration: extractBrandColors — could not read image', ['business_id' => $business->id]);
            return;
        }

        // Scale down to 50x50 to speed up pixel sampling
        $resized = imagescale($image, 50, 50);
        imagedestroy($image);

        $colors = $this->sampleColors($resized);
        imagedestroy($resized);

        if (empty($colors)) {
            return;
        }

        $business->brandColor()->updateOrCreate(
            ['business_id' => $business->id],
            [
                'primary_color'   => $this->normalizeHex($colors[0] ?? null),
                'secondary_color' => $this->normalizeHex($colors[1] ?? null),
                'accent_color'    => $this->normalizeHex($colors[2] ?? null),
            ]
        );
    }

    private function normalizeHex(?string $hex): ?string
    {
        if ($hex === null || $hex === '') {
            return null;
        }

        $hex = strtolower(trim($hex));
        if (preg_match('/^#?([a-f0-9]{6})$/i', $hex, $m)) {
            return '#' . $m[1];
        }

        return null;
    }

    // Samples all pixels, groups similar colors together, returns top 3 as hex
    private function sampleColors(\GdImage $image): array
    {
        $width  = imagesx($image);
        $height = imagesy($image);
        $bucket = [];

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $rgb = imagecolorat($image, $x, $y);

                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8)  & 0xFF;
                $b =  $rgb        & 0xFF;

                // Skip near-white and near-black (backgrounds, not brand colors)
                if (($r > 240 && $g > 240 && $b > 240) || ($r < 15 && $g < 15 && $b < 15)) {
                    continue;
                }

                // Round to nearest 30 to group similar shades together
                $key = round($r / 30) . '_' . round($g / 30) . '_' . round($b / 30);
                $bucket[$key] = ($bucket[$key] ?? 0) + 1;
            }
        }

        arsort($bucket);

        $colors = [];
        foreach (array_keys(array_slice($bucket, 0, 3, true)) as $key) {
            [$r, $g, $b] = array_map(fn($v) => (int) round($v * 30), explode('_', $key));
            $colors[] = sprintf('#%02x%02x%02x', min($r, 255), min($g, 255), min($b, 255));
        }

        return $colors;
    }
}
