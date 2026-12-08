<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument;

use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;
use Orbito\Shared\Search\Application\Search\SearchResources;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

#[AsQueueMessageHandler(queue: 'search-index', tries: 5, timeout: 30, backoff: [5, 15, 30, 60])]
final readonly class IndexSearchDocumentHandler
{
    public function __construct(
        private SearchResources $resources,
    ) {
    }

    /**
     * @throws SearchFailed
     */
    public function handle(IndexSearchDocumentMessage $message): void
    {
        $resource = $this->resources->find(type: $message->resource)
            ?? throw new SearchFailed(message: 'No search provider is registered for '.$message->resource.'.');
        $resource->synchronize(id: $message->id);
    }
}
