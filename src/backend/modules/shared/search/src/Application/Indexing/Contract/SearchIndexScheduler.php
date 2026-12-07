<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\Contract;

use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

interface SearchIndexScheduler
{
    /**
     * @throws SearchFailed
     */
    public function schedule(string $resource, string $id): void;
}
