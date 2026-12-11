<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Application\Search\Request;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\QueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilderResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Sort\SortBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MatchAllQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MultiMatchQuery;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use PHPUnit\Framework\TestCase;

final class RequestBuilderTest extends TestCase
{
    public function testBuildsATextQueryWithPaginationAndOrderedSortFields(): void
    {
        $request = $this->builder()->build(
            resource: $this->createStub(SearchResource::class),
            definition: $this->definition(),
            query: new SearchQuery(
                resource: 'examples',
                query: 'atlas',
                pagination: new PageParameters(page: 3, perPage: 4),
                sorting: new SortParameters(criteria: [
                    new SortCriterion(field: 'name', direction: SortDirection::Ascending),
                    new SortCriterion(field: 'rank', direction: SortDirection::Descending),
                ]),
            ),
        );

        self::assertSame('examples-v1', $request->index);
        self::assertInstanceOf(MultiMatchQuery::class, $request->body->query);
        self::assertSame([
            'from' => 8,
            'size' => 4,
            'track_total_hits' => true,
            '_source' => false,
            'query' => ['multi_match' => ['query' => 'atlas', 'fields' => ['name', 'description']]],
            'sort' => [['name.keyword' => 'asc'], ['priority' => 'desc']],
        ], $request->body->toArray());
    }

    public function testBuildsMatchAllWithoutAnExplicitSort(): void
    {
        $request = $this->builder()->build(
            resource: $this->createStub(SearchResource::class),
            definition: $this->definition(),
            query: new SearchQuery(
                resource: 'examples',
                query: null,
                pagination: new PageParameters(),
                sorting: new SortParameters(),
            ),
        );

        $body = $request->body->toArray();

        self::assertInstanceOf(MatchAllQuery::class, $request->body->query);
        self::assertSame('{"match_all":{}}', json_encode($body['query'], flags: \JSON_THROW_ON_ERROR));
        self::assertArrayNotHasKey('sort', $body);
    }

    public function testRejectsAnUnmappedSortField(): void
    {
        $this->expectException(OperationFailed::class);

        $this->builder()->build(
            resource: $this->createStub(SearchResource::class),
            definition: $this->definition(),
            query: new SearchQuery(
                resource: 'examples',
                query: null,
                pagination: new PageParameters(),
                sorting: new SortParameters(criteria: [
                    new SortCriterion(field: 'unknown', direction: SortDirection::Ascending),
                ]),
            ),
        );
    }

    private function builder(): RequestBuilder
    {
        $resolver = $this->createStub(ResourceQueryBuilderResolver::class);
        $resolver->method('resolve')->willReturn(new QueryBuilder());

        return new RequestBuilder(queries: $resolver, sorts: new SortBuilder());
    }

    private function definition(): IndexDefinition
    {
        return new IndexDefinition(
            index: 'examples-v1',
            fields: [
                new IndexField(name: 'name', type: FieldType::Text, searchable: true, sortKey: 'name'),
                new IndexField(name: 'description', type: FieldType::Text, searchable: true),
                new IndexField(name: 'priority', type: FieldType::Keyword, sortKey: 'rank'),
            ],
        );
    }
}
