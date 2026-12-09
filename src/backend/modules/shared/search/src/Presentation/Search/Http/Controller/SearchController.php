<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Controller;

use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiExceptionResponder;
use Orbito\Shared\ApiKit\Infrastructure\Pagination\Adapter\Laravel\Response\PageResponseFactory;
use Orbito\Shared\Search\Application\Search\Exception\SearchResourceNotFound;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchHandler;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchQuery;
use Orbito\Shared\Search\Presentation\Search\Http\Factory\SearchQueryFactory;
use Orbito\Shared\Search\Presentation\Search\Http\Request\SearchRequest;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class SearchController
{
    public function __construct(
        private SearchQueryFactory $queries,
        private PerformSearchHandler $search,
        private ApiExceptionResponder $errors,
        private PageResponseFactory $pages,
    ) {
    }

    #[ApiResponse(
        status: Response::HTTP_OK,
        type: 'array{data: list<string>, meta: array{current_page: int, per_page: int, total: int, last_page: int}}',
    )]
    #[ApiResponse(
        status: Response::HTTP_NOT_FOUND,
        type: "array{error: array{code: 'not_found', message: string}}",
    )]
    #[ApiResponse(
        status: Response::HTTP_INTERNAL_SERVER_ERROR,
        type: "array{error: array{code: 'internal_error', message: string}}",
    )]
    public function __invoke(SearchRequest $request, string $resource): Response
    {
        try {
            $searchQuery = $this->queries->make(request: $request, resource: $resource);
            $result = $this->search->handle(query: new PerformSearchQuery(searchQuery: $searchQuery));
            $page = new Page(items: $result->ids, parameters: $searchQuery->pagination, total: $result->total);

            return $this->pages->make(page: $page, request: $request);
        } catch (SearchResourceNotFound $exception) {
            throw new NotFoundHttpException(previous: $exception); // @phpstan-ignore missingType.checkedException (Laravel renders this exception as an HTTP 404 response.)
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
