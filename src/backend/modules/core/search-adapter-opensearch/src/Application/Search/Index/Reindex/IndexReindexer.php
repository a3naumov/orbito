<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexManagementClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\DocumentIndexer;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;

final readonly class IndexReindexer
{
    private const int BATCH_SIZE = 500;
    private const int MAX_INDEX_NAME_BYTES = 255;

    public function __construct(
        private IndexManagementClient $indices,
        private DocumentIndexer $indexer,
        private IndexReindexLock $lock,
    ) {
    }

    /**
     * @param IndexDocumentSource<object> $source
     *
     * @throws OperationFailed
     */
    public function reindex(OpenSearchResource $resource, IndexDocumentSource $source): void
    {
        $definition = $resource->indexDefinition;
        $alias = $definition->index;
        $index = null;
        $stage = 'generate an index name';

        try {
            $suffix = '-'.bin2hex(random_bytes(16));
            $index = mb_strcut($alias, 0, self::MAX_INDEX_NAME_BYTES - strlen($suffix), 'UTF-8').$suffix;
            $stage = 'acquire the reindex lock';

            $this->lock->run(alias: $alias, operation: function (\Closure $renewLock) use ($definition, $source, $alias, $index, &$stage): void {
                $stage = 'create the index';
                $this->indices->create(index: $index, definition: $definition);

                $stage = 'load documents';
                $this->indexDocuments(source: $source, index: $index, renewLock: $renewLock);

                $stage = 'refresh the index';
                $renewLock();
                $this->indices->refresh(index: $index);

                $stage = 'switch the alias';
                $renewLock();
                $this->indices->switchAlias(alias: $alias, targetIndex: $index);

                $stage = 'release the reindex lock';
            });
        } catch (\Throwable $exception) {
            $target = $resource->resource->type();

            if (null !== $index) {
                $target .= ' (index '.$index.')';
            }

            throw new OperationFailed(message: sprintf('Could not %s for OpenSearch resource %s. %s', $stage, $target, $exception->getMessage()), previous: $exception);
        }
    }

    /**
     * @param IndexDocumentSource<object> $source
     * @param \Closure(): void            $renewLock
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    private function indexDocuments(IndexDocumentSource $source, string $index, \Closure $renewLock): void
    {
        $documents = [];

        foreach ($source->documents() as $document) {
            $documents[] = $document;

            if (self::BATCH_SIZE === count($documents)) {
                $renewLock();
                $this->indexer->index(batch: new IndexBatch(index: $index, documents: $documents));
                $documents = [];
            }
        }

        if ([] !== $documents) {
            $renewLock();
            $this->indexer->index(batch: new IndexBatch(index: $index, documents: $documents));
        }
    }
}
