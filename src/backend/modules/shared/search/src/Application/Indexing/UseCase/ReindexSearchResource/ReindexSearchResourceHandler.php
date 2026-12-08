<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource;

use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Shared\Search\Application\Indexing\SearchIndexer;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Domain\Indexing\Exception\SearchResourceNotRegistered;

final readonly class ReindexSearchResourceHandler
{
    private const int BATCH_SIZE = 500;

    public function __construct(
        private SearchProviders $providers,
        private SearchIndexer $indexer,
        private SearchIndexBatchScheduler $scheduler,
    ) {
    }

    /**
     * @throws SearchResourceNotRegistered
     * @throws \Throwable
     */
    public function handle(ReindexSearchResourceCommand $command): int
    {
        $registration = $this->providers->find(resource: $command->resource);

        if (!$registration) {
            throw new SearchResourceNotRegistered(message: 'No search provider is registered for '.$command->resource.'.');
        }

        $provider = $registration->indexing();
        $this->indexer->ensure(index: $registration->index());

        $cursor = null;
        $count = 0;

        while ([] !== ($ids = $provider->idsAfter(cursor: $cursor, limit: self::BATCH_SIZE))) {
            $this->scheduler->scheduleBatch(resource: $command->resource, ids: $ids);
            $count += count($ids);
            $cursor = $ids[array_key_last($ids)];
        }

        return $count;
    }
}
