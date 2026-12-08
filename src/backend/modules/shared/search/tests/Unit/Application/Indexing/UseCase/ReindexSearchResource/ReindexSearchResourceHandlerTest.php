<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Indexing\UseCase\ReindexSearchResource;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Application\Indexing\SearchIndexer;
use Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceCommand;
use Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceHandler;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Application\Search\SearchResourceRegistration;
use Orbito\Shared\Search\Domain\Indexing\Exception\SearchResourceNotRegistered;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use PHPUnit\Framework\TestCase;

final class ReindexSearchResourceHandlerTest extends TestCase
{
    public function testQueuesEveryBatchAndReturnsTheTotal(): void
    {
        $firstBatch = array_map(static fn (int $number): string => sprintf('note-%03d', $number), range(1, 500));
        $provider = $this->createMock(SearchIndexingProvider::class);
        $provider->expects(self::exactly(3))->method('idsAfter')->willReturnMap([
            [null, 500, $firstBatch],
            ['note-500', 500, ['note-501']],
            ['note-501', 500, []],
        ]);
        $batches = [];
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::exactly(2))->method('scheduleBatch')->with('notes')->willReturnCallback(
            static function (string $resource, array $ids) use (&$batches): void {
                $batches[] = $ids;
            },
        );
        $handler = $this->handlerForNotes(provider: $provider, scheduler: $scheduler);

        self::assertSame(501, $handler->handle(command: new ReindexSearchResourceCommand(resource: 'notes')));
        self::assertSame([$firstBatch, ['note-501']], $batches);
    }

    public function testEnsuresAnIndexForAnEmptyResource(): void
    {
        $provider = $this->createMock(SearchIndexingProvider::class);
        $provider->expects(self::once())->method('idsAfter')->with(null, 500)->willReturn([]);
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::never())->method('scheduleBatch');
        $handler = $this->handlerForNotes(provider: $provider, scheduler: $scheduler);

        self::assertSame(0, $handler->handle(command: new ReindexSearchResourceCommand(resource: 'notes')));
    }

    public function testRejectsAnUnregisteredResource(): void
    {
        $providers = new SearchProviders();
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::never())->method('ensureIndex');
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::never())->method('scheduleBatch');
        $handler = new ReindexSearchResourceHandler(
            providers: $providers,
            indexer: new SearchIndexer(engine: $engine, providers: $providers),
            scheduler: $scheduler,
        );

        $this->expectException(SearchResourceNotRegistered::class);

        $handler->handle(command: new ReindexSearchResourceCommand(resource: 'missing'));
    }

    private function handlerForNotes(SearchIndexingProvider $provider, SearchIndexBatchScheduler $scheduler): ReindexSearchResourceHandler
    {
        $definition = self::createConfiguredStub(SearchIndexDefinition::class, [
            'index' => new SearchIndex(name: 'notes-index', fields: [], sortFields: []),
        ]);
        $providers = new SearchProviders();
        $providers->register(
            resource: 'notes',
            registration: new SearchResourceRegistration(
                index: static fn (): SearchIndexDefinition => $definition,
                search: static fn (): SearchResourceProvider => throw new \LogicException('Reindexing must not resolve the search provider.'),
                indexing: static fn (): SearchIndexingProvider => $provider,
                dataMapper: static fn (): SearchResourceDataMapper => throw new \LogicException('Reindexing must not resolve the data mapper.'),
            ),
        );
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('ensureIndex')->with('notes-index');

        return new ReindexSearchResourceHandler(
            providers: $providers,
            indexer: new SearchIndexer(engine: $engine, providers: $providers),
            scheduler: $scheduler,
        );
    }
}
