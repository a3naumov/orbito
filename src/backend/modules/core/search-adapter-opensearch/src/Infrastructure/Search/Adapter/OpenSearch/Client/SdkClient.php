<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Client;

use OpenSearch\Client;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;

final readonly class SdkClient implements SearchClient, IndexCatalog
{
    public function __construct(
        private Client $client,
        private ResponseBuilder $responseBuilder,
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
}
