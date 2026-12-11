<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;

interface IndexingClient
{
    /**
     * @param IndexBatch<covariant object> $batch
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function bulkIndex(IndexBatch $batch): void;

    /**
     * @throws OperationFailed
     */
    public function bulkDelete(IndexDeletionBatch $batch): void;

    /**
     * @throws OperationFailed
     */
    public function delete(string $index, string $id): void;
}
