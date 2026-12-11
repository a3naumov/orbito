<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex;

interface IndexReindexLock
{
    /**
     * Runs the operation under the alias lock and supplies a callback to renew it.
     *
     * @param \Closure(\Closure(): void): void $operation
     *
     * @throws \Throwable
     */
    public function run(string $alias, \Closure $operation): void;
}
