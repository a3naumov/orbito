<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument;

use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;
use Orbito\Shared\Search\Application\Indexing\SearchIndexer;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

#[AsQueueMessageHandler(queue: 'search-index', tries: 5, timeout: 30, backoff: [5, 15, 30, 60])]
final readonly class IndexSearchDocumentHandler
{
    public function __construct(
        private SearchIndexer $indexer,
    ) {
    }

    /**
     * @throws SearchFailed
     */
    public function handle(IndexSearchDocumentMessage $message): void
    {
        $this->indexer->write(resource: $message->resource, id: $message->id);
    }
}
