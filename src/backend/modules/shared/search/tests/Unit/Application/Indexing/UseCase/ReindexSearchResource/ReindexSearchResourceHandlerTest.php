<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Indexing\UseCase\ReindexSearchResource;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceCommand;
use Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceHandler;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\SearchResources;
use Orbito\Shared\Search\Domain\Indexing\Exception\SearchResourceNotRegistered;
use PHPUnit\Framework\TestCase;

final class ReindexSearchResourceHandlerTest extends TestCase
{
    public function testQueuesEveryBatchAndReturnsTheTotal(): void
    {
        $firstBatch = array_map(static fn (int $number): string => sprintf('note-%03d', $number), range(1, 500));
        $resource = $this->createMock(SearchResource::class);
        $resource->expects(self::once())->method('prepareReindex');
        $resource->expects(self::exactly(3))->method('idsAfter')->willReturnMap([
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
        $handler = $this->handlerForNotes(resource: $resource, scheduler: $scheduler);

        self::assertSame(501, $handler->handle(command: new ReindexSearchResourceCommand(resource: 'notes')));
        self::assertSame([$firstBatch, ['note-501']], $batches);
    }

    public function testEnsuresAnIndexForAnEmptyResource(): void
    {
        $resource = $this->createMock(SearchResource::class);
        $resource->expects(self::once())->method('prepareReindex');
        $resource->expects(self::once())->method('idsAfter')->with(null, 500)->willReturn([]);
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

        $this->expectException(SearchResourceNotRegistered::class);

        $handler->handle(command: new ReindexSearchResourceCommand(resource: 'missing'));
    }

    private function handlerForNotes(SearchResource $resource, SearchIndexBatchScheduler $scheduler): ReindexSearchResourceHandler
    {
        $resources = new SearchResources();
        $resources->register(type: 'notes', factory: static fn (): SearchResource => $resource);

        return new ReindexSearchResourceHandler(resources: $resources, scheduler: $scheduler);
    }
}
