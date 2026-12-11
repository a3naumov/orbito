<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Client;

use OpenSearch\Client;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Index\IndexNameValidator;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Request\Bulk\BulkRequestBodyBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Response\Bulk\BulkDeleteResponseValidator;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Response\Bulk\BulkResponseValidator;

final readonly class SdkClient implements SearchClient, IndexCatalog, IndexingClient
{
    public function __construct(
        private Client $client,
        private ResponseBuilder $responseBuilder,
        private BulkRequestBodyBuilder $bulkRequestBodyBuilder,
        private BulkResponseValidator $bulkResponseValidator,
        private BulkDeleteResponseValidator $bulkDeleteResponseValidator,
        private IndexNameValidator $indexNameValidator,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function search(Request $request): Response
    {
        try {
            $payload = $this->client->search([
                'index' => $request->index,
                // Reject partial results after shard errors or timeouts to keep pagination totals accurate.
                'allow_partial_search_results' => false,
                'body' => $request->body->toArray(),
            ]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'The OpenSearch request failed.', previous: $exception);
        }

        if (!is_array($payload)) {
            throw new OperationFailed(message: 'OpenSearch did not return a JSON object.');
        }

        return $this->responseBuilder->build(payload: $payload);
    }

    /**
     * @throws OperationFailed
     */
    public function exists(string $index): bool
    {
        try {
            return $this->client->indices()->exists([
                'index' => $index,
                'expand_wildcards' => 'all',
            ]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not check OpenSearch index '.$index.'.', previous: $exception);
        }
    }

    /**
     * @param IndexBatch<covariant object> $batch
     *
     * @throws InvalidIndexDefinition
     * @throws OperationFailed
     */
    public function bulkIndex(IndexBatch $batch): void
    {
        if ($batch->requireAlias) {
            $this->indexNameValidator->validate(name: $batch->index, kind: 'alias');
        }

        $body = $this->bulkRequestBodyBuilder->build(batch: $batch);
        $payload = $this->sendBulkRequest(
            index: $batch->index,
            body: $body,
            failureMessage: 'OpenSearch bulk indexing failed for '.$batch->index.'.',
            requireAlias: $batch->requireAlias,
        );

        $this->bulkResponseValidator->validate(index: $batch->index, payload: $payload, expectedItems: count($batch->documents));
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

        $this->indexNameValidator->validate(name: $batch->index, kind: 'index');

        if ($batch->requireAlias) {
            $alias = $batch->index;

            // OpenSearch does not apply require_alias to bulk delete actions.
            try {
                $exists = $this->client->indices()->existsAlias(['name' => $alias, 'expand_wildcards' => 'all']);
            } catch (\Throwable $exception) {
                throw new OperationFailed(message: 'Could not check OpenSearch alias '.$alias.'.', previous: $exception);
            }

            if (!$exists) {
                throw new OperationFailed(message: 'OpenSearch alias '.$alias.' is required for bulk deletion.');
            }
        }

        $target = 1 === count($batch->ids) ? $batch->index.' (document '.$batch->ids[0].')' : $batch->index;

        // Bulk preserves structured results for missing documents and missing indices.
        $payload = $this->sendBulkRequest(
            index: $batch->index,
            body: $this->bulkRequestBodyBuilder->buildDeletion(batch: $batch),
            failureMessage: 'OpenSearch bulk deletion failed for '.$target.'.',
        );

        $this->bulkDeleteResponseValidator->validate(batch: $batch, payload: $payload);
    }

    /**
     * @param list<array<string, mixed>> $body
     *
     * @throws OperationFailed
     */
    private function sendBulkRequest(string $index, array $body, string $failureMessage, bool $requireAlias = false): mixed
    {
        $parameters = [
            'index' => $index,
            'body' => $body,
            'client' => ['headers' => ['Content-Type' => 'application/x-ndjson']],
        ];

        if ($requireAlias) {
            $parameters['require_alias'] = true;
        }

        try {
            return $this->client->bulk($parameters);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: $failureMessage, previous: $exception);
        }
    }
}
