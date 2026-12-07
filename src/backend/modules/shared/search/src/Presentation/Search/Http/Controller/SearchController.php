<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Controller;

use Dedoc\Scramble\Attributes\Header as ApiHeader;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiExceptionResponder;
use Orbito\Shared\ApiKit\Infrastructure\Pagination\Adapter\Laravel\Response\PageResponseFactory;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchHandler;
use Orbito\Shared\Search\Application\Search\UseCase\PerformSearch\PerformSearchQuery;
use Orbito\Shared\Search\Presentation\Search\Http\Presenter\SearchResourcePresenters;
use Orbito\Shared\Search\Presentation\Search\Http\Request\SearchRequest;
use Symfony\Component\HttpFoundation\Response;

final readonly class SearchController
{
    public function __construct(
        private ApiExceptionResponder $errors,
        private PageResponseFactory $pages,
        private SearchResourcePresenters $presenters,
    ) {
    }

    #[ApiResponse(
        400,
        'Missing Content-Type or invalid JSON object.',
        type: "array{error: array{code: 'bad_request', message: string}}",
    )]
    #[ApiResponse(
        415,
        'Only application/json is supported.',
        type: "array{error: array{code: 'http_error', message: string}}",
    )]
    #[ApiHeader('Accept-Query', type: 'string', example: 'application/json', status: 415)]
    #[ApiResponse(
        422,
        'Invalid search fields or pagination.',
        type: "array{error: array{code: 'validation_failed', message: string, details: array<string, list<string>>}}",
    )]
    #[ApiResponse(
        503,
        'The search index is unavailable.',
        type: "array{error: array{code: 'internal_error', message: string}}",
    )]
    public function __invoke(SearchRequest $request, PerformSearchHandler $handler): Response
    {
        try {
            $resource = $request->resource();
            $page = $handler->handle(query: new PerformSearchQuery(
                resource: $resource,
                text: $request->text(),
                pagination: $request->parameters(),
                sorting: $request->sorting(),
            ));
            $response = $this->pages->make(
                page: $page,
                request: $request,
                resource: $this->presenters->get(resource: $resource),
            );
            $response->headers->set('Accept-Query', 'application/json');
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
