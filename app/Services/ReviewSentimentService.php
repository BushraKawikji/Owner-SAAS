<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReviewSentimentService
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';
    private const TIMEOUT_SECONDS = 15;
    private const MAX_TOKENS = 20;

    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.openai.api_key');
        $this->model  = (string) config('services.openai.responses_model', 'gpt-4o');
    }

    // Returns true only when the review is clearly positive
    public function isPositive(string $reviewText): bool
    {
        $reviewText = trim($reviewText);

        if ($reviewText === '') {
            return false;
        }

        $prompt = sprintf(
            'Classify this customer review as positive or negative. ' .
                'Consider it NEGATIVE if it contains: complaints, criticism, insults, inappropriate language, or negative sentiment. ' .
                'Consider it POSITIVE only if it is clearly favorable, praising, or appreciative. ' .
                'Reply with ONLY a JSON object: {"sentiment": "positive"} or {"sentiment": "negative"}. ' .
                'Review text: "%s"',
            mb_substr($reviewText, 0, 2000)
        );

        $response = $this->callApi($prompt);

        if ($response === null) {
            return false;
        }

        $sentiment = strtolower(trim($response['sentiment'] ?? ''));

        return $sentiment === 'positive';
    }

    /**
     * @return array{sentiment: string}|null
     */
    private function callApi(string $prompt): ?array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(self::TIMEOUT_SECONDS)
                ->post(self::OPENAI_CHAT_URL, [
                    'model'           => $this->model,
                    'messages'        => [
                        [
                            'role'    => 'system',
                            'content' => 'You classify review sentiment. Reply only with JSON: {"sentiment": "positive"} or {"sentiment": "negative"}.',
                        ],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature'     => 0.1,
                    'max_tokens'      => self::MAX_TOKENS,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::warning('ReviewSentiment: API error', [
                    'status' => $response->status(),
                    'error'  => $response->json('error.message'),
                ]);

                return null;
            }

            $content = $response->json('choices.0.message.content');
            $decoded = is_string($content) ? json_decode($content, true) : null;

            if (! is_array($decoded) || ! isset($decoded['sentiment'])) {
                Log::warning('ReviewSentiment: invalid response', ['content' => $content]);

                return null;
            }

            return $decoded;
        } catch (\Throwable $e) {
            Log::warning('ReviewSentiment: exception', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
