<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Controller;

use Illuminate\Http\JsonResponse;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use Orbito\Shared\Search\Presentation\Search\Http\Request\SearchRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class SearchController
{
    public function __construct(
        private SearchResourceRegistry $resources,
    ) {
    }

    /**
     * Validate a search request for a resource.
     *
     * Omit all search options by sending an empty JSON object.
     * A registered resource currently returns HTTP 501. An unknown resource returns HTTP 404.
     *
     * @throws NotFoundHttpException
     * @throws \InvalidArgumentException
     */
    public function __invoke(SearchRequest $request, string $resource): JsonResponse
    {
        if (null === $this->resources->find(type: $resource)) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse([
            'error' => [
                'code' => 'search_not_implemented',
                'message' => 'Search is not implemented yet.',
            ],
        ], JsonResponse::HTTP_NOT_IMPLEMENTED, ['Cache-Control' => 'no-store']);
    }
}
