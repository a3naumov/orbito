<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Application\Indexing\UseCase\ReindexSearchResource;

use Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceCommand;
use Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceHandler;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResource;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResourceDefinition;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Indexing\Exception\OpenSearchResourceNotFound;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\SearchResources;
use PHPUnit\Framework\TestCase;

final class ReindexSearchResourceHandlerTest extends TestCase
{
    public function testQueuesEveryBatchAndReturnsTheTotal(): void
    {
        $firstBatch = array_map(static fn (int $number): string => sprintf('note-%03d', $number), range(1, 500));
        $resource = $this->openSearchResource(idsAfter: static function (?string $cursor, int $limit) use ($firstBatch): array {
            self::assertSame(500, $limit);

            return match ($cursor) {
                null => $firstBatch,
                'note-500' => ['note-501'],
                'note-501' => [],
                default => throw new \LogicException('Unexpected reindex cursor.'),
            };
        });
        $batches = [];
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::exactly(2))->method('scheduleBatch')->with('notes')->willReturnCallback(
            static function (string $resource, array $ids) use (&$batches): void {
                $batches[] = $ids;
            },
        );
        $handler = $this->handlerForNotes(resource: $resource, scheduler: $scheduler);

        self::assertSame(501, $handler->handle(command: new ReindexSearchResourceCommand(resource: 'notes')));
        self::assertSame([$firstBatch, ['note-501']], $batches);
    }

    public function testEnsuresAnIndexForAnEmptyResource(): void
    {
        $resource = $this->openSearchResource(idsAfter: static function (?string $cursor, int $limit): array {
            self::assertNull($cursor);
            self::assertSame(500, $limit);

            return [];
        });
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::never())->method('scheduleBatch');
        $handler = $this->handlerForNotes(resource: $resource, scheduler: $scheduler);

        self::assertSame(0, $handler->handle(command: new ReindexSearchResourceCommand(resource: 'notes')));
    }

    public function testRejectsAnUnregisteredResource(): void
    {
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::never())->method('scheduleBatch');
        $handler = new ReindexSearchResourceHandler(resources: new SearchResources(), scheduler: $scheduler);

        $this->expectException(OpenSearchResourceNotFound::class);
        $this->expectExceptionMessage('Unknown search provider.');

        $handler->handle(command: new ReindexSearchResourceCommand(resource: 'missing'));
    }

    public function testRejectsAResourceThatDoesNotUseOpenSearch(): void
    {
        $resource = $this->createStub(SearchResource::class);
        $scheduler = $this->createMock(SearchIndexBatchScheduler::class);
        $scheduler->expects(self::never())->method('scheduleBatch');
        $handler = $this->handlerForNotes(resource: $resource, scheduler: $scheduler);

        $this->expectException(OpenSearchResourceNotFound::class);
        $this->expectExceptionMessage('Search provider does not use OpenSearch.');

        $handler->handle(command: new ReindexSearchResourceCommand(resource: 'notes'));
    }

    private function openSearchResource(\Closure $idsAfter): OpenSearchResource
    {
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('ensureIndex')->with('notes-index');

        return new OpenSearchResource(
            engine: $engine,
            definition: new OpenSearchResourceDefinition(
                index: static fn (): SearchIndex => new SearchIndex(name: 'notes-index', fields: [], sortFields: []),
                criteria: static fn (): never => throw new \LogicException('Reindexing does not query the index.'),
                results: static fn (): never => throw new \LogicException('Reindexing does not load search results.'),
                document: static fn (): never => throw new \LogicException('The queued worker loads the document.'),
                idsAfter: $idsAfter,
            ),
        );
    }

    private function handlerForNotes(SearchResource $resource, SearchIndexBatchScheduler $scheduler): ReindexSearchResourceHandler
    {
        $resources = new SearchResources();
        $resources->register(type: 'notes', factory: static fn (): SearchResource => $resource);

        return new ReindexSearchResourceHandler(resources: $resources, scheduler: $scheduler);
    }
}
