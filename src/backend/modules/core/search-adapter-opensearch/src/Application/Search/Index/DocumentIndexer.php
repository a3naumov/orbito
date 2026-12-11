<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;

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
            $this->assertDocumentId(index: $batch->index, id: $document->id);
        }

        $this->client->bulkIndex(batch: $batch);
    }

    /**
     * @throws OperationFailed
     */
    public function delete(string $index, string $id): void
    {
        $this->bulkDelete(batch: new IndexDeletionBatch(index: $index, ids: [$id]));
    }

    /**
     * @throws OperationFailed
     */
    public function bulkDelete(IndexDeletionBatch $batch): void
    {
        if ([] === $batch->ids) {
            return;
        }

        foreach ($batch->ids as $id) {
            $this->assertDocumentId(index: $batch->index, id: $id);
        }

        $this->client->bulkDelete(batch: $batch);
    }

    /**
     * @throws OperationFailed
     */
    private function assertDocumentId(string $index, string $id): void
    {
        if ('' === trim($id)) {
            throw new OperationFailed(message: 'A document in OpenSearch index '.$index.' is missing its ID.');
        }
    }
}
