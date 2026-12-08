<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\UseCase\ReindexSearchResource;

use Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResource;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Indexing\Exception\OpenSearchResourceNotFound;
use Orbito\Shared\Search\Application\Search\SearchResources;

final readonly class ReindexSearchResourceHandler
{
    private const int BATCH_SIZE = 500;

    public function __construct(
        private SearchResources $resources,
        private SearchIndexBatchScheduler $scheduler,
    ) {
    }

    /**
     * @throws OpenSearchResourceNotFound
     * @throws \Throwable
     */
    public function handle(ReindexSearchResourceCommand $command): int
    {
        $resource = $this->resources->find(type: $command->resource);

        if (null === $resource) {
            throw new OpenSearchResourceNotFound(message: 'Unknown search provider.');
        }

        if (!$resource instanceof OpenSearchResource) {
            throw new OpenSearchResourceNotFound(message: 'Search provider does not use OpenSearch.');
        }

        $resource->prepareReindex();

        $cursor = null;
        $count = 0;

        while ([] !== ($ids = $resource->idsAfter(cursor: $cursor, limit: self::BATCH_SIZE))) {
            $this->scheduler->scheduleBatch(resource: $command->resource, ids: $ids);
            $count += count($ids);
            $cursor = $ids[array_key_last($ids)];
        }

        return $count;
    }
}
