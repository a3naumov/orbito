<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Indexing\Adapter\Laravel;

use Illuminate\Database\DatabaseManager;
use Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;

final readonly class LaravelSearchIndexBatchScheduler implements SearchIndexBatchScheduler
{
    public function __construct(
        private DatabaseManager $database,
        private SearchIndexScheduler $scheduler,
    ) {
    }

    /**
     * @param non-empty-list<string> $ids
     *
     * @throws \Throwable
     */
    public function scheduleBatch(string $resource, array $ids): void
    {
        $this->database->connection()->transaction(function () use ($resource, $ids): void {
            foreach ($ids as $id) {
                $this->scheduler->schedule(resource: $resource, id: $id);
            }
        });
    }
}
