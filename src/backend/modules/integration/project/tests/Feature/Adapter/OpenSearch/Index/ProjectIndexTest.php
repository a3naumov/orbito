<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\OpenSearch\Index;

use Illuminate\Foundation\Testing\TestCase;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResourceCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\IndexMappingBuilder;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;
use Orbito\Integration\Project\Port\User\CurrentUser;
use Orbito\Integration\Project\Port\User\Exception\CurrentUserLookupFailed;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use PHPUnit\Framework\Attributes\TestWith;

final class ProjectIndexTest extends TestCase
{
    private const string OWNER_ID = '00000000-0000-4000-8000-000000000001';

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
                'user_id' => ['type' => 'keyword'],
            ],
        ], $this->app->make(IndexMappingBuilder::class)->build(definition: $definition));
    }

    public function testBuildsTheIndexQueryForTheRegisteredProjectResource(): void
    {
        $user = $this->createStub(CurrentUser::class);
        $user->method('userId')->willReturn(Uuid::fromString(value: self::OWNER_ID));
        $this->app->instance(CurrentUser::class, $user);

        $resource = $this->app->make(SearchResourceRegistry::class)->find(type: ProjectSearchResource::TYPE);
        self::assertInstanceOf(ProjectSearchResource::class, $resource);

        $openSearchResources = $this->app->make(OpenSearchResourceCatalog::class)->all();
        self::assertCount(1, $openSearchResources);
        self::assertSame($resource, $openSearchResources[0]->resource);

        $request = $this->app->make(RequestBuilder::class)->build(
            resource: $resource,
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
        self::assertSame(['bool' => [
            'must' => [['multi_match' => ['query' => 'atlas', 'fields' => ['name', 'key', 'description']]]],
            'filter' => [['term' => ['user_id' => self::OWNER_ID]]],
        ]], $body['query']);
        self::assertSame([['name.keyword' => 'asc']], $body['sort']);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testDoesNotCallOpenSearchWhenThereIsNoCurrentUser(bool $lookupFails): void
    {
        $user = $this->createStub(CurrentUser::class);
        $lookupFailure = new CurrentUserLookupFailed(message: 'Test lookup failure.');
        if ($lookupFails) {
            $user->method('userId')->willThrowException($lookupFailure);
        } else {
            $user->method('userId')->willReturn(null);
        }
        $this->app->instance(CurrentUser::class, $user);

        $client = $this->createMock(SearchClient::class);
        $client->expects(self::never())->method('search');
        $this->app->instance(SearchClient::class, $client);

        try {
            $this->app->make(SearchEngine::class)->search(
                resource: new ProjectSearchResource(),
                query: new SearchQuery(
                    resource: ProjectSearchResource::TYPE,
                    query: null,
                    pagination: new PageParameters(),
                    sorting: new SortParameters(),
                ),
            );
            self::fail('Expected the search engine to reject the request.');
        } catch (SearchFailed $exception) {
            $cause = $exception->getPrevious();
            self::assertInstanceOf(OperationFailed::class, $cause);
            self::assertSame($lookupFails ? $lookupFailure : null, $cause->getPrevious());
        }
    }
}
