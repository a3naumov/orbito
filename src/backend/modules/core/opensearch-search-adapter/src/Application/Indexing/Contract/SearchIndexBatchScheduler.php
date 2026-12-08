<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\Contract;

interface SearchIndexBatchScheduler
{
    /**
     * Schedule a batch of indexing jobs atomically.
     *
     * @param non-empty-list<string> $ids
     *
     * @throws \Throwable
     */
    public function scheduleBatch(string $resource, array $ids): void;
}
