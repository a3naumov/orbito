<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;

final readonly class DocumentIndexer
{
    public function __construct(
        private IndexingClient $client,
    ) {
    }

    /**
     * @template TSource of object
     *
     * @param IndexBatch<TSource> $batch
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function index(IndexBatch $batch): void
    {
        if ([] === $batch->documents) {
            return;
        }

        if ('' === trim($batch->index)) {
            throw new OperationFailed(message: 'An OpenSearch bulk request requires a target index.');
        }

        foreach ($batch->documents as $document) {
            if ('' === trim($document->id)) {
                throw new OperationFailed(message: 'A document in OpenSearch index '.$batch->index.' is missing its ID.');
            }
        }

        $this->client->bulkIndex(batch: $batch);
    }
}
