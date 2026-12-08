<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Shared\Search\Application\Search\SearchResources;
use Orbito\Shared\Search\Domain\Indexing\Exception\SearchResourceNotRegistered;

final readonly class ReindexSearchResourceHandler
{
    private const int BATCH_SIZE = 500;

    public function __construct(
        private SearchResources $resources,
        private SearchIndexBatchScheduler $scheduler,
    ) {
    }

    /**
     * @throws SearchResourceNotRegistered
     * @throws \Throwable
     */
    public function handle(ReindexSearchResourceCommand $command): int
    {
        $resource = $this->resources->find(type: $command->resource);

        if (null === $resource) {
            throw new SearchResourceNotRegistered(message: 'No search provider is registered for '.$command->resource.'.');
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
