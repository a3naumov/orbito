<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Indexing;

use Orbito\Shared\Queue\Application\Queue\Contract\QueueBus;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueDispatchFailed;
use Orbito\Shared\Search\Application\Indexing\QueueSearchIndexScheduler;
use Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument\IndexSearchDocumentMessage;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use PHPUnit\Framework\TestCase;

final class QueueSearchIndexSchedulerTest extends TestCase
{
    public function testDispatchesTheResourceAndDocumentIdentifier(): void
    {
        $queue = $this->createMock(QueueBus::class);
        $queue->expects(self::once())->method('dispatch')->with(new IndexSearchDocumentMessage(resource: 'notes', id: 'note-1'));

        new QueueSearchIndexScheduler(queue: $queue)->schedule(resource: 'notes', id: 'note-1');
    }

    public function testPreservesTheCauseWhenDispatchFails(): void
    {
        $failure = new QueueDispatchFailed('Queue unavailable.');
        $queue = $this->createStub(QueueBus::class);
        $queue->method('dispatch')->willThrowException($failure);

        try {
            new QueueSearchIndexScheduler(queue: $queue)->schedule(resource: 'notes', id: 'note-1');
            self::fail('Expected the search exception.');
        } catch (SearchFailed $exception) {
            self::assertSame($failure, $exception->getPrevious());
        }
    }
}
