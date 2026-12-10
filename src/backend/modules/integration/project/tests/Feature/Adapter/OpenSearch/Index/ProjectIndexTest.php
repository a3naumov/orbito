<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\OpenSearch\Index;

use Illuminate\Foundation\Testing\TestCase;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResourceCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\IndexMappingBuilder;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final class ProjectIndexTest extends TestCase
{
    public function testBuildsTheProjectIndexDefinition(): void
    {
        $definition = $this->app->make(IndexDefinitionReader::class)->read(indexClass: ProjectIndex::class);

        self::assertSame('projects', $definition->index);
        self::assertSame(['name', 'key', 'description'], $definition->searchFields);
        self::assertSame(['name' => 'name.keyword', 'key' => 'key'], $definition->sortFields);
        self::assertSame([
            'properties' => [
                'name' => ['type' => 'text', 'fields' => ['keyword' => ['type' => 'keyword']]],
                'key' => ['type' => 'keyword'],
                'description' => ['type' => 'text'],
            ],
        ], $this->app->make(IndexMappingBuilder::class)->build(definition: $definition));
    }

    public function testBuildsTheIndexQueryForTheRegisteredProjectResource(): void
    {
        $resource = $this->app->make(SearchResourceRegistry::class)->find(type: ProjectSearchResource::TYPE);
        self::assertInstanceOf(ProjectSearchResource::class, $resource);

        $openSearchResources = $this->app->make(OpenSearchResourceCatalog::class)->all();
        self::assertCount(1, $openSearchResources);
        self::assertSame($resource, $openSearchResources[0]->resource);

        $request = $this->app->make(RequestBuilder::class)->build(
            definition: $openSearchResources[0]->indexDefinition,
            query: new SearchQuery(
                resource: $resource->type(),
                query: 'atlas',
                pagination: new PageParameters(),
                sorting: new SortParameters(criteria: [
                    new SortCriterion(field: 'name', direction: SortDirection::Ascending),
                ]),
            ),
        );
        $body = $request->body->toArray();

        self::assertSame('projects', $request->index);
        self::assertSame(['multi_match' => ['query' => 'atlas', 'fields' => ['name', 'key', 'description']]], $body['query']);
        self::assertSame([['name.keyword' => 'asc']], $body['sort']);
    }
}
