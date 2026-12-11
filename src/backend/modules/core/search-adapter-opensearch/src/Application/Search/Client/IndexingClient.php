<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;

interface IndexingClient
{
    /**
     * @param IndexBatch<covariant object> $batch
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function bulkIndex(IndexBatch $batch): void;
}
