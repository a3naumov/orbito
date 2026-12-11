<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Presentation\Search\Console\Command;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use OpenSearch\Namespaces\IndicesNamespace;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\QueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Console\Output\BufferedOutput;

final class ListIndicesCommandTest extends TestCase
{
    private const string COMMAND = 'opensearch:indices:list';

    public function testDisplaysTheDeclaredProjectIndexWhenItHasNotBeenCreated(): void
    {
        $this->mockProjectIndexExists(exists: false);

        $this->artisan(self::COMMAND)
            ->expectsTable(['Resource', 'Index', 'Status'], [['projects', 'projects', 'Not created']])
            ->assertSuccessful();
    }

    public function testDisplaysAnExistingProjectIndexNameAsReady(): void
    {
        $this->mockProjectIndexExists(exists: true);

        $this->artisan(self::COMMAND)
            ->expectsTable(['Resource', 'Index', 'Status'], [['projects', 'projects', 'Ready']])
            ->assertSuccessful();
    }

    public function testDisplaysTheResourceTypeSeparatelyFromTheIndexName(): void
    {
        $this->app->instance(
            SearchResourceRegistry::class,
            new SearchResourceRegistry(resources: [new ExampleSearchResource()]),
        );

        $catalog = $this->createMock(IndexCatalog::class);
        $catalog->expects(self::once())->method('exists')->with('examples-v1')->willReturn(true);
        $this->app->instance(IndexCatalog::class, $catalog);

        $this->artisan(self::COMMAND)
            ->expectsTable(['Resource', 'Index', 'Status'], [['examples', 'examples-v1', 'Ready']])
            ->assertSuccessful();
    }

    #[TestWith([true, "\e[32mReady"])]
    #[TestWith([false, "\e[31mNot created"])]
    public function testColorsTheStatusInDecoratedOutput(bool $exists, string $expectedStatus): void
    {
        $this->mockProjectIndexExists(exists: $exists);
        $output = new BufferedOutput(decorated: true);

        $exitCode = $this->app->make(Kernel::class)->call(self::COMMAND, outputBuffer: $output);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString($expectedStatus, $output->fetch());
    }

    public function testIgnoresResourcesWithoutOpenSearchConfiguration(): void
    {
        $resource = $this->createStub(SearchResource::class);
        $resource->method('type')->willReturn('other');
        $this->app->instance(SearchResourceRegistry::class, new SearchResourceRegistry(resources: [$resource]));

        $catalog = $this->createMock(IndexCatalog::class);
        $catalog->expects(self::never())->method('exists');
        $this->app->instance(IndexCatalog::class, $catalog);

        $this->artisan(self::COMMAND)
            ->expectsOutput('No indices found.')
            ->assertSuccessful();
    }

    public function testReportsInvalidIndexDefinitions(): void
    {
        $this->app->make(SearchResourceRegistry::class)->register(resource: new InvalidIndexSearchResource());
        $catalog = $this->createMock(IndexCatalog::class);
        $catalog->expects(self::never())->method('exists');
        $this->app->instance(IndexCatalog::class, $catalog);

        $this->artisan(self::COMMAND)
            ->expectsOutput('Missing Index attribute on '.\stdClass::class.'.')
            ->assertFailed();
    }

    public function testPropagatesClientInitializationFailureToArtisan(): void
    {
        $factory = $this->createMock(GuzzleClientFactory::class);
        $factory->expects(self::once())->method('create')->willThrowException(new \RuntimeException('Invalid client options.'));
        $this->app->instance(GuzzleClientFactory::class, $factory);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('Could not initialize the OpenSearch client.');

        $this->artisan(self::COMMAND)->run();
    }

    public function testReportsAFailureToConnectToOpenSearch(): void
    {
        $indices = $this->createStub(IndicesNamespace::class);
        $indices->method('exists')->willThrowException(new \RuntimeException('Connection refused.'));
        $sdk = $this->createStub(Client::class);
        $sdk->method('indices')->willReturn($indices);
        $this->app->instance(Client::class, $sdk);

        $this->artisan(self::COMMAND)
            ->expectsOutput('Could not check OpenSearch index projects.')
            ->assertFailed();
    }

    private function mockProjectIndexExists(bool $exists): void
    {
        $indices = $this->createMock(IndicesNamespace::class);
        $indices->expects(self::once())->method('exists')->with([
            'index' => 'projects',
            'expand_wildcards' => 'all',
        ])->willReturn($exists);

        $sdk = $this->createStub(Client::class);
        $sdk->method('indices')->willReturn($indices);

        $factory = $this->createStub(GuzzleClientFactory::class);
        $factory->method('create')->willReturn($sdk);
        $this->app->instance(GuzzleClientFactory::class, $factory);
    }
}

#[OpenSearchResource(
    indexDefinition: \stdClass::class,
    queryBuilder: QueryBuilder::class,
    documentSource: EmptyIndexDocumentSource::class,
)]
final readonly class InvalidIndexSearchResource implements SearchResource
{
    public function type(): string
    {
        return 'invalid';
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
        #[Field(name: 'name', type: FieldType::Keyword)]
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
