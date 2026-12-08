<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Feature\Presentation\Search\Http\Factory;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Presentation\Search\Http\Factory\SearchQueryFactory;
use Orbito\Shared\Search\Presentation\Search\Http\Request\SearchRequest;

final class SearchQueryFactoryTest extends TestCase
{
    public function testBuildsAQueryFromValidatedJsonAndTheRouteResource(): void
    {
        $query = $this->searchQuery(body: '{"resource":"users","query":"atlas","page":2,"per_page":10,"sort":"name,-key"}');

        self::assertSame('projects', $query->resource);
        self::assertSame('atlas', $query->query);
        self::assertEquals(new PageParameters(page: 2, perPage: 10), $query->pagination);
        self::assertEquals([
            new SortCriterion(field: 'name', direction: SortDirection::Ascending),
            new SortCriterion(field: 'key', direction: SortDirection::Descending),
        ], $query->sorting->criteria);
    }

    public function testUsesSearchDefaultsForAnEmptyJsonObject(): void
    {
        $query = $this->searchQuery(body: '{}');

        self::assertNull($query->query);
        self::assertEquals(new PageParameters(), $query->pagination);
        self::assertSame([], $query->sorting->criteria);
    }

    private function searchQuery(string $body): SearchQuery
    {
        $request = Request::create(
            '/api/search/projects?query=ignored&sort=ignored&page=99',
            'QUERY',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: $body,
        );
        $this->app->instance('request', $request);

        return new SearchQueryFactory()->make(
            request: $this->app->make(SearchRequest::class),
            resource: 'projects',
        );
    }
}
