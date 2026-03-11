<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessType;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiBusinessTypeMatcherService
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';
    private const CHAT_TIMEOUT = 40;

    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    /**
     * Determines the business type for a given business.
     * Returns an existing BusinessType if matched, or creates a new one.
     */
    public function resolveBusinessType(Business $business): BusinessType
    {
        $existingTypes = BusinessType::pluck('type_name', 'id')->toArray();

        if (empty($existingTypes)) {
            return $this->createNewType($business);
        }

        $matchResult = $this->askAiForMatch($business, $existingTypes);

        if ($matchResult !== null && isset($matchResult['matched_id'])) {
            $matchedType = BusinessType::find($matchResult['matched_id']);

            if ($matchedType !== null) {
                Log::info('AiBusinessTypeMatcher: matched existing type', [
                    'business_id' => $business->id,
                    'type_id' => $matchedType->id,
                    'type_name' => $matchedType->type_name,
                ]);

                return $matchedType;
            }
        }

        $suggestedName = $matchResult['new_type_name'] ?? null;

        return $this->createNewType($business, $suggestedName);
    }

    /**
     * @param array<int, string> $existingTypes id => type_name
     * @return array{matched_id: int|null, new_type_name: string|null}|null
     */
    private function askAiForMatch(Business $business, array $existingTypes): ?array
    {
        $typesList = collect($existingTypes)
            ->map(fn (string $name, int $id) => "ID:{$id} = \"{$name}\"")
            ->implode("\n");

        $prompt = sprintf(
            'Business Google Places categories:' . "\n" .
            'Primary (EN): "%s" | Primary (AR): "%s"' . "\n" .
            'Secondary (EN): "%s" | Secondary (AR): "%s"' . "\n\n" .
            'Existing business types (match if this business fits the same core concept):' . "\n" .
            '%s' . "\n\n" .
            'Rules:' . "\n" .
            '- Match if the business shares the same MAIN concept as an existing type (e.g. categories "restaurant, pizza, drinks, games" still match "pizza restaurant").' . "\n" .
            '- If no match: suggest a NEW type name. The type name MUST be 1 or 2 words only, lowercase, generic (e.g. "pizza restaurant", "coffee shop", "italian restaurant").' . "\n" .
            '- Do NOT use long or specific names like "italian spaghetti seafood restaurant" or "family pizza and pasta house".' . "\n" .
            '- Purpose: types group restaurants that share the same menu template; use the core concept only.' . "\n\n" .
            'Reply with JSON only. If matched: {"matched_id": <ID>, "new_type_name": null}. If new type: {"matched_id": null, "new_type_name": "exactly two words lowercase"}',
            $business->primary_category_en ?? '',
            $business->primary_category_ar ?? '',
            $business->secondary_category_en ?? '',
            $business->secondary_category_ar ?? '',
            $typesList
        );

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::CHAT_TIMEOUT)
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You classify restaurants into business types. Reply only with the JSON object. '
                                . 'Match when the business has the same CORE concept as an existing type (do not require identical categories). '
                                . 'When suggesting a new type_name: use 1 or 2 words maximum, lowercase, generic (e.g. "pizza restaurant", "burger restaurant", "coffee shop", "dessert shop", "shawarma restaurant", "bakery", "cafe", "italian restaurant"). '
                                . 'Never use long or specific names like "italian spaghetti seafood restaurant" or "authentic italian food restaurant".',
                        ],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.1,
                    'max_tokens' => 150,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (!$response->successful()) {
                Log::warning('AiBusinessTypeMatcher: API error', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);

                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = is_string($content) ? json_decode($content, true) : null;

            if (!is_array($decoded)) {
                Log::warning('AiBusinessTypeMatcher: invalid JSON', ['content' => $content]);

                return null;
            }

            $matchedId = isset($decoded['matched_id']) && is_numeric($decoded['matched_id'])
                ? (int) $decoded['matched_id']
                : null;

            $rawNewName = is_string($decoded['new_type_name'] ?? null) ? trim($decoded['new_type_name']) : null;
            $newTypeName = $rawNewName !== null && $rawNewName !== '' ? $this->normalizeTypeName($rawNewName) : null;

            return [
                'matched_id' => $matchedId,
                'new_type_name' => $newTypeName,
            ];
        } catch (\Throwable $e) {
            Log::warning('AiBusinessTypeMatcher: exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function createNewType(Business $business, ?string $suggestedName = null): BusinessType
    {
        $typeName = $this->resolveTypeName($business, $suggestedName);

        $type = BusinessType::create(['type_name' => $typeName]);

        Log::info('AiBusinessTypeMatcher: created new type', [
            'business_id' => $business->id,
            'type_id' => $type->id,
            'type_name' => $typeName,
        ]);

        return $type;
    }

    private function resolveTypeName(Business $business, ?string $suggestedName): string
    {
        if (filled($suggestedName)) {
            return $this->normalizeTypeName($suggestedName);
        }

        $primary = $business->primary_category_en ?? '';
        $secondary = $business->secondary_category_en ?? '';

        $combined = trim("{$primary} {$secondary}");

        return $combined !== '' ? $this->normalizeTypeName($combined) : 'restaurant';
    }

    /**
     * Enforces business type format: 1–2 words, lowercase, generic.
     * Trims and collapses whitespace; keeps only the first two words if longer.
     */
    private function normalizeTypeName(string $name): string
    {
        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $name)));
        if ($normalized === '') {
            return 'restaurant';
        }

        $words = explode(' ', $normalized);
        if (count($words) <= 2) {
            return $normalized;
        }

        return implode(' ', array_slice($words, 0, 2));
    }
}
