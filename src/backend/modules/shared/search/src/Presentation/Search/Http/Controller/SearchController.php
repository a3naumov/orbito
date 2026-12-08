<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Controller;

use Illuminate\Http\JsonResponse;
use Orbito\Shared\Search\Presentation\Search\Http\Request\SearchRequest;

final readonly class SearchController
{
    /**
     * Validate a search request for a resource.
     *
     * Search currently returns HTTP 501 after validating the JSON body.
     * Omit all search options by sending an empty JSON object.
     *
     * @throws \InvalidArgumentException
     */
    public function __invoke(SearchRequest $request, string $resource): JsonResponse
    {
        return new JsonResponse([
            'error' => [
                'code' => 'search_not_implemented',
                'message' => 'Search is not implemented yet.',
            ],
        ], JsonResponse::HTTP_NOT_IMPLEMENTED, ['Cache-Control' => 'no-store']);
    }
}
