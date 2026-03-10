<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Log;

class AiContentGenerationService
{
    /**
     * Attempts AI-based menu generation when no external links (HS, website) are available.
     *
     * @return bool Whether menu content was successfully generated and persisted.
     */
    public function extractWhenNoLinks(Business $business): bool
    {
        Log::info('AiContentGeneration: extractWhenNoLinks called (not yet implemented)', [
            'business_id' => $business->id,
        ]);

        return false;
    }
}
