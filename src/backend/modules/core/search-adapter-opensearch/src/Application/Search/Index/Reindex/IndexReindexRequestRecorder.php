<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

interface IndexReindexRequestRecorder
{
    /**
     * Ensures there is a pending request for the document.
     *
     * @throws OperationFailed
     */
    public function record(string $resource, string $documentId): void;
}
