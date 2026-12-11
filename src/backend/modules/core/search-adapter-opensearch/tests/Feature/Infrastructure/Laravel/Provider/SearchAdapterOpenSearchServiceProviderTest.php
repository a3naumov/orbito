<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Infrastructure\Laravel\Provider;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\TestCase;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine\OpensearchSearchEngine;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\QueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\SearchResourceNotConfigured;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Body;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Pagination\PageWindow;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MatchAllQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MultiMatchQuery;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Client\SdkClient;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final class SearchAdapterOpenSearchServiceProviderTest extends TestCase
{
    public function testBindsTheOpenSearchEngineAndClient(): void
    {
        self::assertInstanceOf(OpensearchSearchEngine::class, $this->app->make(SearchEngine::class));
        self::assertInstanceOf(SdkClient::class, $this->app->make(SearchClient::class));
    }

    public function testReusesTheSdkClientWithinTheContainerScope(): void
    {
        $first = $this->createStub(Client::class);
        $second = $this->createStub(Client::class);
        $factory = $this->createMock(GuzzleClientFactory::class);
        $factory->expects(self::exactly(2))->method('create')->willReturnOnConsecutiveCalls($first, $second);
        $this->app->instance(GuzzleClientFactory::class, $factory);

        self::assertSame($first, $this->app->make(Client::class));
        self::assertSame($first, $this->app->make(Client::class));
        $this->app->forgetScopedInstances();
        self::assertSame($second, $this->app->make(Client::class));
    }

    public function testReportsInvalidClientConfigurationAsAnApiServerError(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        config(['opensearch.connect_timeout' => -1]);

        $this->json('QUERY', '/api/search/projects', ['query' => 'atlas'])
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
    }

    public function testPassesConfiguredTimeoutsAndBuildsTheSdkResponse(): void
    {
        config([
            'opensearch.url' => 'https://search.example',
            'opensearch.connect_timeout' => 0.25,
            'opensearch.timeout' => 1.5,
        ]);

        $sdk = $this->createStub(Client::class);
        $sdk->method('search')->willReturn([
            'took' => 4,
            'timed_out' => false,
            '_shards' => ['total' => 1, 'successful' => 1, 'skipped' => 0, 'failed' => 0],
            'hits' => [
                'total' => ['value' => 1, 'relation' => 'eq'],
                'hits' => [['_id' => 'one', '_index' => 'examples-v1']],
            ],
        ]);
        $factory = $this->createMock(GuzzleClientFactory::class);
        $factory->expects(self::once())->method('create')->with([
            'base_uri' => 'https://search.example',
            'connect_timeout' => 0.25,
            'timeout' => 1.5,
        ])->willReturn($sdk);
        $this->app->instance(GuzzleClientFactory::class, $factory);

        $response = $this->app->make(SearchClient::class)->search(request: new Request(
            index: 'examples-v1',
            body: new Body(
                pagination: new PageWindow(from: 0, size: 10),
                query: new MatchAllQuery(),
            ),
        ));

        self::assertSame(4, $response->took);
        self::assertSame('one', $response->hits->hits[0]->id);
    }

    public function testSearchesUsingTheResourceAttributeAndReturnsTheParsedResult(): void
    {
        $client = $this->createMock(SearchClient::class);
        $client->expects(self::once())
            ->method('search')
            ->with(self::callback(static fn (Request $request): bool => 'examples-v1' === $request->index
                && $request->body->query instanceof MultiMatchQuery
                && 'atlas' === $request->body->query->text
                && ['name'] === $request->body->query->fields))
            ->willReturn($this->app->make(ResponseBuilder::class)->build(payload: [
                'took' => 4,
                'timed_out' => false,
                '_shards' => ['total' => 1, 'successful' => 1, 'skipped' => 0, 'failed' => 0],
                'hits' => [
                    'total' => ['value' => 3, 'relation' => 'eq'],
                    'hits' => [
                        ['_id' => 'two', '_index' => 'examples-v1'],
                        ['_id' => 'one', '_index' => 'examples-v1'],
                    ],
                ],
            ]));
        $this->app->instance(SearchClient::class, $client);

        $result = $this->app->make(SearchEngine::class)->search(resource: new ExampleSearchResource(), query: $this->searchQuery());

        self::assertSame(['two', 'one'], $result->ids);
        self::assertSame(3, $result->total);
    }

    public function testDoesNotCallTheClientWithoutAnOpenSearchResourceAttribute(): void
    {
        $client = $this->createMock(SearchClient::class);
        $client->expects(self::never())->method('search');
        $this->app->instance(SearchClient::class, $client);

        $resource = $this->createStub(SearchResource::class);
        $resource->method('type')->willReturn('examples');

        try {
            $this->app->make(SearchEngine::class)->search(resource: $resource, query: $this->searchQuery());
            self::fail('Expected the search engine to reject the resource.');
        } catch (SearchFailed $exception) {
            $cause = $exception->getPrevious();
            self::assertInstanceOf(SearchResourceNotConfigured::class, $cause);
            self::assertSame('No OpenSearchResource attribute is declared for resource examples.', $cause->getMessage());
        }
    }

    public function testPreservesTheCauseOfAClientFailure(): void
    {
        $failure = new OperationFailed(message: 'Search service timed out.');
        $client = $this->createMock(SearchClient::class);
        $client->expects(self::once())->method('search')->willThrowException($failure);
        $this->app->instance(SearchClient::class, $client);

        try {
            $this->app->make(SearchEngine::class)->search(resource: new ExampleSearchResource(), query: $this->searchQuery());
            self::fail('Expected the search engine to fail.');
        } catch (SearchFailed $exception) {
            self::assertSame($failure, $exception->getPrevious());
        }
    }

    public function testDoesNotCallTheClientWhenTheResourceQueryBuilderCannotBeResolved(): void
    {
        $client = $this->createMock(SearchClient::class);
        $client->expects(self::never())->method('search');
        $this->app->instance(SearchClient::class, $client);
        $this->app->bind(QueryBuilder::class, static function (): never {
            throw new \RuntimeException('Could not create the builder.');
        });

        try {
            $this->app->make(SearchEngine::class)->search(resource: new ExampleSearchResource(), query: $this->searchQuery());
            self::fail('Expected the search engine to reject the resource query builder.');
        } catch (SearchFailed $exception) {
            $cause = $exception->getPrevious();
            self::assertInstanceOf(OperationFailed::class, $cause);
            self::assertSame('Could not resolve the OpenSearch query builder for resource examples.', $cause->getMessage());
            self::assertSame('Could not create the builder.', $cause->getPrevious()?->getMessage());
        }
    }

    private function searchQuery(): SearchQuery
    {
        return new SearchQuery(
            resource: 'examples',
            query: 'atlas',
            pagination: new PageParameters(),
            sorting: new SortParameters(),
        );
    }
}

#[OpenSearchResource(
    indexDefinition: ExampleIndex::class,
    queryBuilder: QueryBuilder::class,
    documentSource: EmptyIndexDocumentSource::class,
)]
final readonly class ExampleSearchResource implements SearchResource
{
    public function type(): string
    {
        return 'examples';
    }
}

#[Index(name: 'examples-v1')]
final readonly class ExampleIndex
{
    public function __construct(
        #[Field(name: 'name', type: FieldType::Text, searchable: true)]
        public string $name,
    ) {
    }
}

/**
 * @implements IndexDocumentSource<ExampleIndex>
 */
final readonly class EmptyIndexDocumentSource implements IndexDocumentSource
{
    public function documents(): iterable
    {
        return [];
    }
}
