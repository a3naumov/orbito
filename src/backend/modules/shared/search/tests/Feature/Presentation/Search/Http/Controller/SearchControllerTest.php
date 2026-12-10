<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Feature\Presentation\Search\Http\Controller;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Testing\TestResponse;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

final class SearchControllerTest extends TestCase
{
    private const string ENDPOINT = '/api/search/projects';

    public function testRequiresAuthentication(): void
    {
        $this->queryJson(self::ENDPOINT, ['query' => 'atlas'])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    public function testOnlyRegistersTheQueryMethod(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertMethodNotAllowed()
            ->assertHeader('Allow', 'QUERY');
    }

    public function testAcceptsSearchOptionsInAJsonBody(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        $this->mock(SearchEngine::class)
            ->shouldReceive('search')
            ->once()
            ->andReturn(new SearchResult(ids: [], total: 0));

        $this->queryJson(self::ENDPOINT, [
            'query' => 'atlas',
            'page' => 2,
            'per_page' => 20,
            'sort' => 'name,-rank',
        ])->assertOk();
    }

    public function testReturnsMatchingIdsAndPaginationWhenTheEngineSucceeds(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        $this->mock(SearchEngine::class)
            ->shouldReceive('search')
            ->once()
            ->andReturn(new SearchResult(ids: ['project-2', 'project-1'], total: 5));

        $this->queryJson(self::ENDPOINT, ['page' => 2, 'per_page' => 2])
            ->assertOk()
            ->assertExactJson([
                'data' => ['project-2', 'project-1'],
                'meta' => ['current_page' => 2, 'per_page' => 2, 'total' => 5, 'last_page' => 3],
            ]);
    }

    public function testReportsUnexpectedEngineFailuresAsServerErrors(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        $this->mock(SearchEngine::class)
            ->shouldReceive('search')
            ->once()
            ->andThrow(new \RuntimeException('Engine failure.'));

        $this->queryJson(self::ENDPOINT, ['query' => 'atlas'])
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
    }

    public function testAcceptsAnEmptyObjectAndIgnoresUrlParameters(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        $this->mock(SearchEngine::class)
            ->shouldReceive('search')
            ->once()
            ->andReturn(new SearchResult(ids: [], total: 0));

        $this->queryWithBody(body: '{}', uri: self::ENDPOINT.'?query[]=atlas&per_page=101')->assertOk();
    }

    public function testRejectsAnUnregisteredResource(): void
    {
        $this->withoutMiddleware(Authenticate::class);

        $this->queryJson('/api/search/unknown', ['query' => 'atlas'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function testRejectsMissingOrUnsupportedContentType(): void
    {
        $this->withoutMiddleware(Authenticate::class);

        $this->queryWithBody(body: '{}', contentType: null)->assertBadRequest();
        $this->queryWithBody(body: '{}', contentType: 'text/plain')
            ->assertUnsupportedMediaType()
            ->assertHeader('Accept-Query', 'application/json');
    }

    public function testRejectsMalformedJsonOrNonObjectBodies(): void
    {
        $this->withoutMiddleware(Authenticate::class);

        foreach (['', '{', '[]', 'null'] as $body) {
            $this->queryWithBody(body: $body)->assertBadRequest()->assertJsonPath('error.code', 'bad_request');
        }
    }

    public function testRejectsInvalidSearchOptions(): void
    {
        $this->withoutMiddleware(Authenticate::class);

        $this->queryJson(self::ENDPOINT, [
            'query' => ['atlas'],
            'page' => 0,
            'per_page' => 101,
            'sort' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['query', 'page', 'per_page', 'sort']]]);
    }

    public function testRejectsInvalidSortCriteria(): void
    {
        $this->withoutMiddleware(Authenticate::class);

        foreach (['name,,key', '--key', 'name,-name', 'name, key'] as $sort) {
            $this->queryJson(self::ENDPOINT, ['sort' => $sort])
                ->assertUnprocessable()
                ->assertJsonPath('error.code', 'validation_failed')
                ->assertJsonStructure(['error' => ['details' => ['sort']]]);
        }
    }

    private function queryWithBody(string $body, ?string $contentType = 'application/json', string $uri = self::ENDPOINT): TestResponse
    {
        return $this->call('QUERY', $uri, server: [
            'HTTP_ACCEPT' => 'application/json',
            // Symfony otherwise supplies a default Content-Type for QUERY requests.
            'CONTENT_TYPE' => $contentType ?? '',
        ], content: $body);
    }
}
