<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing;

use Orbito\Shared\Queue\Application\Queue\Contract\QueueBus;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueDispatchFailed;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;
use Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument\IndexSearchDocumentMessage;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final readonly class QueueSearchIndexScheduler implements SearchIndexScheduler
{
    public function __construct(
        private QueueBus $queue,
    ) {
    }

    public function schedule(string $resource, string $id): void
    {
        try {
            $this->queue->dispatch(message: new IndexSearchDocumentMessage(resource: $resource, id: $id));
        } catch (QueueDispatchFailed $exception) {
            throw new SearchFailed(message: 'Could not schedule search indexing.', previous: $exception);
        }
    }
}
