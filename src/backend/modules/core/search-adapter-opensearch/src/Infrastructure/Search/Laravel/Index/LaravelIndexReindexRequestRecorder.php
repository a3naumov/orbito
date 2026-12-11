<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Index;

use Illuminate\Database\ConnectionInterface;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexRequestRecorder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

final readonly class LaravelIndexReindexRequestRecorder implements IndexReindexRequestRecorder
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {
    }

    public function record(string $resource, string $documentId): void
    {
        try {
            $this->connection->table('opensearch_reindex_requests')->insertOrIgnore([
                'resource' => $resource,
                'document_id' => $documentId,
            ]);
        } catch (\PDOException $exception) { // @phpstan-ignore catch.neverThrown (Laravel does not declare database exceptions on Query Builder inserts.)
            $message = 'Could not record an OpenSearch reindex request for '.$resource.' (document '.$documentId.').';

            throw new OperationFailed(message: $message, previous: $exception);
        }
    }
}
