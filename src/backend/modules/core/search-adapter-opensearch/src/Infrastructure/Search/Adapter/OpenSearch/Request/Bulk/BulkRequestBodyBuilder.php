<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Request\Bulk;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSourceMapper;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;

final readonly class BulkRequestBodyBuilder
{
    public function __construct(
        private IndexDocumentSourceMapper $sourceMapper,
    ) {
    }

    /**
     * @param IndexBatch<covariant object> $batch
     *
     * @return list<array<string, mixed>>
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function build(IndexBatch $batch): array
    {
        $body = [];

        foreach ($batch->documents as $document) {
            $body[] = ['index' => ['_id' => $document->id]];
            $body[] = $this->sourceMapper->map(document: $document, index: $batch->index);
        }

        return $body;
    }
}
