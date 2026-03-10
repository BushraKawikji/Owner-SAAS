<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScrapeMenuRequest;
use App\Models\Business;
use App\Services\MenuScraperService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuScraperService $scraperService,
    ) {}

    public function scrape(ScrapeMenuRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $business = Business::findOrFail($validated['business_id']);

        $result = $this->scraperService->scrapeUrl(
            business: $business,
            url: $validated['url'],
            sourceType: $validated['source_type'] ?? 'hungerstation',
        );

        $statusCode = $result['persisted']
            ? Response::HTTP_CREATED
            : Response::HTTP_UNPROCESSABLE_ENTITY;

        return response()->json([
            'success' => $result['persisted'],
            'message' => $result['message'],
            'data' => $result['content_source'],
        ], $statusCode);
    }
}
