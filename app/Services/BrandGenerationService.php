<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generates brand copy and imagery for a business:
 *   - Authority headline EN + AR  ("Best [X] in [City]")
 *   - Emotional sentence  EN + AR  (story-based from website if available, else quality-based)
 *   - Hero image (wide-format header image via DALL-E 3, stored under hero-images/)
 *
 * Call generate() to run all three and persist in one save().
 * Each method can also be called individually — call $business->save() yourself afterward.
 */
class BrandGenerationService
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';

    private const OPENAI_IMAGE_URL = 'https://api.openai.com/v1/images/generations';

    private const CHAT_TIMEOUT_SECONDS = 55;

    private const IMAGE_TIMEOUT_SECONDS = 60;

    private const FETCH_TIMEOUT_SECONDS = 20;

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';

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
     * Run all three brand generators (authority headline, emotional sentence, hero image) and save the business.
     */
    public function generate(Business $business): void
    {
        $this->generateAuthorityHeadline($business);
        $this->generateEmotionalSentence($business);
        $this->generateHeroImage($business);

        $business->save();
        Log::info('BrandGeneration: completed', ['business_id' => $business->id]);
    }

    /**
     * Generate "Best [X] in [City]" headline in English and Arabic.
     * Assigns authority_headline_en and authority_headline_ar directly on $business (does NOT save).
     */
    public function generateAuthorityHeadline(Business $business): void
    {
        $cityEn = $business->city_en ?? '';
        $cityAr = $business->city_ar ?? $cityEn;
        $primaryEn = $business->primary_category_en ?? '';
        $primaryAr = $business->primary_category_ar ?? $primaryEn;
        $secondaryEn = $business->secondary_category_en ?? '';
        $secondaryAr = $business->secondary_category_ar ?? $secondaryEn;
        $typeName = $business->businessType?->type_name ?? $primaryEn;

        $prompt = sprintf(
            'Generate a short, impactful authority headline for a business. ' .
            'Structure: "Best [Business Type Focus] in [City]". ' .
            'Primary category: "%s" (Arabic: "%s"), secondary: "%s" (Arabic: "%s"). Business type: "%s". City: "%s" (Arabic: "%s"). ' .
            'Examples: "Best Shawarma in Riyadh", "Best Italian Food in Jeddah", "Best Coffee in Khobar". ' .
            'Reply with ONLY a JSON object: {"authority_headline_en": "Best ... in ...", "authority_headline_ar": "أفضل ... في ..."}. Keep both short and impactful.',
            $primaryEn, $primaryAr,
            $secondaryEn, $secondaryAr,
            $typeName,
            $cityEn, $cityAr
        );

        $data = $this->chatJson(
            'You generate authority headlines in English and Arabic. Reply only with the JSON object.',
            $prompt,
            200,
            'BrandGeneration: generateAuthorityHeadline'
        );

        if ($data === null) {
            return;
        }

        $en = trim((string) ($data['authority_headline_en'] ?? ''));
        $ar = trim((string) ($data['authority_headline_ar'] ?? ''));

        if ($en !== '') {
            $business->authority_headline_en = $en;
        }
        if ($ar !== '') {
            $business->authority_headline_ar = $ar;
        }
    }

    /**
     * Generate emotional sentence in English and Arabic.
     * Uses website About Us / story if available; otherwise derives from categories and location.
     * Assigns emotional_sentence_en and emotional_sentence_ar directly on $business (does NOT save).
     */
    public function generateEmotionalSentence(Business $business): void
    {
        $primaryEn = $business->primary_category_en ?? '';
        $primaryAr = $business->primary_category_ar ?? $primaryEn;
        $secondaryEn = $business->secondary_category_en ?? '';
        $secondaryAr = $business->secondary_category_ar ?? $secondaryEn;
        $cityEn = $business->city_en ?? '';
        $cityAr = $business->city_ar ?? $cityEn;

        $websiteText = $this->fetchWebsiteStoryText($business->website_url ?? '');

        if ($websiteText !== '') {
            $prompt = sprintf(
                'Based on this excerpt from the business website (About Us / story / history): "%s". ' .
                'Generate a short emotional sentence (1-2 sentences) that captures their story or passion, in English and Arabic. ' .
                'Example: "Our family\'s traditional Italian recipes brought to Jeddah." ' .
                'Reply with ONLY a JSON object: {"emotional_sentence_en": "...", "emotional_sentence_ar": "..."}.',
                mb_substr($websiteText, 0, 3000)
            );
        } else {
            $prompt = sprintf(
                'Generate a short quality-based emotional sentence for this business. ' .
                'Primary category: "%s" (AR: "%s"), secondary: "%s" (AR: "%s"). City: "%s" (AR: "%s"). ' .
                'Examples: ' .
                'Shawarma in Riyadh -> "Serving authentic shawarma made with fresh ingredients and bold flavors." ' .
                'Italian in Jeddah -> "Inspired by traditional Italian flavors, crafted with passion in the heart of Jeddah." ' .
                'Coffee in Khobar -> "A cozy space serving freshly brewed coffee made with care and quality." ' .
                'Reply with ONLY a JSON object: {"emotional_sentence_en": "...", "emotional_sentence_ar": "..."}.',
                $primaryEn, $primaryAr,
                $secondaryEn, $secondaryAr,
                $cityEn, $cityAr
            );
        }

        $data = $this->chatJson(
            'You generate short emotional brand sentences in English and Arabic. Reply only with the JSON object.',
            $prompt,
            300,
            'BrandGeneration: generateEmotionalSentence'
        );

        if ($data === null) {
            return;
        }

        $en = trim((string) ($data['emotional_sentence_en'] ?? ''));
        $ar = trim((string) ($data['emotional_sentence_ar'] ?? ''));

        if ($en !== '') {
            $business->emotional_sentence_en = $en;
        }
        if ($ar !== '') {
            $business->emotional_sentence_ar = $ar;
        }
    }

    /**
     * Generate a wide-format (1792x1024) hero/header image via DALL-E 3.
     * Downloads the image and assigns the stored path to $business->hero_img (does NOT save).
     */
    public function generateHeroImage(Business $business): void
    {
        $typeName = $business->businessType?->type_name ?? $business->primary_category_en ?? 'restaurant';
        $primary = $business->primary_category_en ?? $business->primary_category_ar ?? '';
        $city = $business->city_en ?? $business->city_ar ?? '';

        $prompt = sprintf(
            'High-quality, wide-format website header image for a %s business. %s. Location: %s. ' .
            'Visually represent the type of food or beverage: appetizing, photorealistic, suitable for customer attraction. ' .
            'Examples: pizza restaurant -> large close-up of freshly baked pizza; ' .
            'shawarma -> beautifully wrapped shawarma with fresh ingredients; ' .
            'coffee shop -> artistic coffee cup with latte art in a cozy setting. ' .
            'No text or logos in the image. Professional, inviting, wide aspect ratio.',
            $typeName,
            $primary ?: 'Food and beverage',
            $city ?: 'Saudi Arabia'
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::IMAGE_TIMEOUT_SECONDS)
                ->post(self::OPENAI_IMAGE_URL, [
                    'model' => 'dall-e-3',
                    'prompt' => $prompt,
                    'n' => 1,
                    'size' => '1792x1024',
                ]);

            if (! $response->successful()) {
                Log::warning('BrandGeneration: generateHeroImage API failed', [
                    'business_id' => $business->id,
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);

                return;
            }

            $imageUrl = $response->json('data.0.url');
            if (empty($imageUrl)) {
                Log::warning('BrandGeneration: generateHeroImage returned no URL', ['business_id' => $business->id]);

                return;
            }

            $storedPath = $this->menuScraperService->downloadAndStoreImage($imageUrl, 'hero-images');
            if ($storedPath !== null) {
                $business->hero_img = $storedPath;
            }
        } catch (\Throwable $e) {
            Log::warning('BrandGeneration: generateHeroImage exception', [
                'business_id' => $business->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Call OpenAI Chat Completions with response_format json_object.
     * Logs the actual API error (status + message) on failure instead of silently returning null.
     *
     * @return array<string, mixed>|null
     */
    private function chatJson(string $systemPrompt, string $userPrompt, int $maxTokens, string $logContext): ?array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::CHAT_TIMEOUT_SECONDS)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => $maxTokens,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::warning("{$logContext}: API error", [
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);

                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = is_string($content) ? json_decode($content, true) : $content;

            if (! is_array($decoded)) {
                Log::warning("{$logContext}: response not a valid JSON object", ['content' => $content]);

                return null;
            }

            return $decoded;
        } catch (\Throwable $e) {
            Log::warning("{$logContext}: exception", ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Try About Us / story pages on the business website; return visible text for GPT context.
     */
    private function fetchWebsiteStoryText(string $websiteUrl): string
    {
        $websiteUrl = trim($websiteUrl);
        if ($websiteUrl === '' || ! filter_var($websiteUrl, FILTER_VALIDATE_URL)) {
            return '';
        }

        $parsed = parse_url($websiteUrl);
        $host = $parsed['host'] ?? '';
        if ($host === '') {
            return '';
        }

        $scheme = $parsed['scheme'] ?? 'https';
        $baseUrl = $scheme . '://' . $host;
        $paths = ['/about', '/about-us', '/our-story', '/story', '/who-we-are', '/contact', '/'];

        foreach ($paths as $path) {
            $html = $this->fetchHtml($baseUrl . $path);
            if ($html === '') {
                continue;
            }

            $text = strip_tags(preg_replace('/<script[^>]*>.*?<\/script>/is', '', $html));
            $text = trim(preg_replace('/\s+/', ' ', $text));
            if (mb_strlen($text) > 150) {
                return $text;
            }
        }

        return '';
    }

    private function fetchHtml(string $url): string
    {
        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(self::FETCH_TIMEOUT_SECONDS)
                ->get($url);

            return $response->successful() ? $response->body() : '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}
