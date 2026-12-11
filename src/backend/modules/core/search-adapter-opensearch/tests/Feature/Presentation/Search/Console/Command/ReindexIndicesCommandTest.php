<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Presentation\Search\Console\Command;

use Illuminate\Cache\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Cache;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexManagementClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\QueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Console\Output\BufferedOutput;

final class ReindexIndicesCommandTest extends TestCase
{
    private const string COMMAND = 'opensearch:indices:reindex';

    public function testReindexesAllResourcesWhenNoResourcesAreSpecified(): void
    {
        $client = $this->configureResources(documentCount: 0);

        $this->artisan(self::COMMAND)
            ->expectsOutput('OpenSearch reindex completed.')
            ->assertSuccessful();

        self::assertSame(['create', 'refresh', 'switch', 'create', 'refresh', 'switch'], array_column($client->events, 0));
        self::assertSame(['primary-v1', 'secondary-v1'], $client->aliases);
    }

    public function testSelectsCommaSeparatedResourcesInOrderAndReindexesDuplicatesOnce(): void
    {
        $client = $this->configureResources(documentCount: 0);

        $this->artisan(self::COMMAND, ['resources' => 'secondary, primary, secondary'])
            ->assertSuccessful();

        self::assertSame(['secondary-v1', 'primary-v1'], $client->aliases);
    }

    public function testStreamsDocumentsInBatchesBeforeRefreshingAndSwitchingTheAlias(): void
    {
        $client = $this->configureResources(documentCount: 501);

        $this->artisan(self::COMMAND, ['resources' => 'primary'])->assertSuccessful();

        $index = $client->events[0][1];
        self::assertMatchesRegularExpression('/^primary-v1-[a-f0-9]{32}$/', $index);
        self::assertSame([
            ['create', $index, 'primary-v1'],
            ['bulk', $index, 500, 500, '1', '500'],
            ['bulk', $index, 1, 501, '501', '501'],
            ['refresh', $index],
            ['switch', $index, 'primary-v1'],
        ], $client->events);
    }

    #[TestWith(['primary,unknown', 'Unknown OpenSearch resource unknown.'])]
    #[TestWith(['primary, ', 'Resource types must not be empty.'])]
    public function testRejectsInvalidSelectionsBeforeWriting(string $resources, string $error): void
    {
        $client = $this->configureResources(documentCount: 1);

        $this->artisan(self::COMMAND, ['resources' => $resources])
            ->expectsOutput($error)
            ->assertFailed();

        self::assertSame([], $client->events);
    }

    #[TestWith(['primary,broken-source'])]
    #[TestWith([null])]
    public function testRejectsAnUnresolvableSourceBeforeWriting(?string $resources): void
    {
        $client = $this->configureResources(documentCount: 1);
        $this->app->make(SearchResourceRegistry::class)->register(resource: new ReindexResourceWithBrokenSource());

        $this->artisan(self::COMMAND, null === $resources ? [] : ['resources' => $resources])
            ->expectsOutput('Could not resolve the OpenSearch document source for resource broken-source.')
            ->assertFailed();

        self::assertSame([], $client->events);
    }

    public function testStopsAfterABulkFailureAndReleasesTheLockForARetry(): void
    {
        $client = $this->configureResources(documentCount: 501);
        $client->failAtBatch = 2;

        $output = new BufferedOutput();
        $exitCode = $this->app->make(Kernel::class)->call(self::COMMAND, ['resources' => 'primary,secondary'], $output);
        $error = $output->fetch();

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Could not load documents for OpenSearch resource primary (index primary-v1-', $error);
        self::assertStringContainsString('Bulk request failed.', $error);

        self::assertSame(['create', 'bulk', 'bulk'], array_column($client->events, 0));
        $failedIndex = $client->events[0][1];

        $client->events = [];
        $client->failAtBatch = null;
        $this->artisan(self::COMMAND, ['resources' => 'primary'])->assertSuccessful();

        self::assertNotSame($failedIndex, $client->events[0][1]);
        self::assertSame(['primary-v1'], $client->aliases);
    }

    public function testDoesNotCreateAnIndexWhileAnotherRunHoldsTheAliasLock(): void
    {
        $client = $this->configureResources(documentCount: 0);
        /** @var Repository $cache */
        $cache = Cache::store();
        $lock = $cache->lock('opensearch:reindex:'.hash('sha256', 'primary-v1'), 300);
        self::assertTrue($lock->get());

        try {
            $this->artisan(self::COMMAND, ['resources' => 'primary'])
                ->expectsOutputToContain('Reindexing is already in progress for OpenSearch alias primary-v1.')
                ->assertFailed();

            self::assertSame([], $client->events);
        } finally {
            $lock->release();
        }
    }

    public function testDoesNotSwitchTheAliasAfterLosingTheLock(): void
    {
        $client = $this->configureResources(documentCount: 0);
        $client->afterRefresh = function (): void {
            $this->travel(301)->seconds();
        };

        try {
            $this->artisan(self::COMMAND, ['resources' => 'primary'])
                ->expectsOutputToContain('Lost the reindex lock for OpenSearch alias primary-v1.')
                ->assertFailed();

            self::assertSame(['create', 'refresh'], array_column($client->events, 0));
        } finally {
            $this->travelBack();
        }
    }

    private function configureResources(int $documentCount): RecordingReindexClient
    {
        $this->app->instance(SearchResourceRegistry::class, new SearchResourceRegistry(resources: [
            new PrimaryReindexResource(),
            new SecondaryReindexResource(),
        ]));

        $documents = new ReindexDocuments(count: $documentCount);
        $this->app->instance(ReindexDocuments::class, $documents);

        $client = new RecordingReindexClient(documents: $documents);
        $this->app->instance(IndexManagementClient::class, $client);
        $this->app->instance(IndexingClient::class, $client);

        return $client;
    }
}

final class RecordingReindexClient implements IndexManagementClient, IndexingClient
{
    public array $events = [];
    public array $aliases = [];
    public ?int $failAtBatch = null;
    public ?\Closure $afterRefresh = null;

    private int $batches = 0;

    public function __construct(
        private readonly ReindexDocuments $documents,
    ) {
    }

    public function create(string $index, IndexDefinition $definition): void
    {
        $this->events[] = ['create', $index, $definition->index];
    }

    public function bulkIndex(IndexBatch $batch): void
    {
        $documents = $batch->documents;
        $this->events[] = [
            'bulk',
            $batch->index,
            count($documents),
            $this->documents->yielded,
            $documents[0]->id,
            $documents[array_key_last($documents)]->id,
        ];

        if ($this->failAtBatch === ++$this->batches) {
            throw new OperationFailed(message: 'Bulk request failed.');
        }
    }

    public function refresh(string $index): void
    {
        $this->events[] = ['refresh', $index];

        if (null !== $this->afterRefresh) {
            ($this->afterRefresh)();
        }
    }

    public function delete(string $index, string $id): void
    {
        $this->bulkDelete(batch: new IndexDeletionBatch(index: $index, ids: [$id]));
    }

    public function bulkDelete(IndexDeletionBatch $batch): void
    {
        throw new \LogicException('Reindexing should not delete documents.');
    }

    public function switchAlias(string $alias, string $targetIndex): void
    {
        $this->events[] = ['switch', $targetIndex, $alias];
        $this->aliases[] = $alias;
    }
}

final class ReindexDocuments
{
    public int $yielded = 0;

    public function __construct(
        public readonly int $count,
    ) {
    }
}

#[Index(name: 'primary-v1')]
readonly class ReindexExampleIndex
{
    public function __construct(
        #[Field(name: 'name', type: FieldType::Keyword)]
        public string $name,
    ) {
    }
}

#[Index(name: 'secondary-v1')]
final readonly class SecondaryReindexExampleIndex extends ReindexExampleIndex
{
}

/**
 * @implements IndexDocumentSource<ReindexExampleIndex>
 */
final readonly class ReindexExampleDocumentSource implements IndexDocumentSource
{
    public function __construct(
        private ReindexDocuments $documents,
    ) {
    }

    public function documents(): iterable
    {
        for ($id = 1; $id <= $this->documents->count; ++$id) {
            ++$this->documents->yielded;

            yield new IndexDocument(id: (string) $id, source: new ReindexExampleIndex(name: 'Example '.$id));
        }
    }
}

#[OpenSearchResource(
    indexDefinition: ReindexExampleIndex::class,
    queryBuilder: QueryBuilder::class,
    documentSource: ReindexExampleDocumentSource::class,
)]
final readonly class PrimaryReindexResource implements SearchResource
{
    public function type(): string
    {
        return 'primary';
    }
}

#[OpenSearchResource(
    indexDefinition: SecondaryReindexExampleIndex::class,
    queryBuilder: QueryBuilder::class,
    documentSource: ReindexExampleDocumentSource::class,
)]
final readonly class SecondaryReindexResource implements SearchResource
{
    public function type(): string
    {
        return 'secondary';
    }
}

#[OpenSearchResource(
    indexDefinition: ReindexExampleIndex::class,
    queryBuilder: QueryBuilder::class,
    documentSource: IndexDocumentSource::class,
)]
final readonly class ReindexResourceWithBrokenSource implements SearchResource
{
    public function type(): string
    {
        return 'broken-source';
    }
}
