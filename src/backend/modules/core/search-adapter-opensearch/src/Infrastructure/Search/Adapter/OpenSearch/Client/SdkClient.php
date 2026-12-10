<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Client;

use OpenSearch\GuzzleClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\OpenSearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Response\ResponseBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Config\ClientConfig;

final readonly class SdkClient implements OpenSearchClient
{
    public function __construct(
        private ClientConfig $config,
        private GuzzleClientFactory $clients,
        private ResponseBuilder $responseBuilder,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function search(Request $request): Response
    {
        try {
            $client = $this->clients->create([
                'base_uri' => $this->config->url(),
                'connect_timeout' => $this->config->connectTimeout(),
                'timeout' => $this->config->timeout(),
            ]);

            $payload = $client->search([
                'index' => $request->index,
                // Reject partial results after shard errors or timeouts to keep pagination totals accurate.
                'allow_partial_search_results' => false,
                'body' => $request->body->toArray(),
            ]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'The OpenSearch request failed.', previous: $exception);
        }

        if (!is_array($payload)) { // @phpstan-ignore function.alreadyNarrowedType (The SDK transport can return a non-array response.)
            throw new OperationFailed(message: 'OpenSearch did not return a JSON object.');
        }

        return $this->responseBuilder->build(payload: $payload);
    }
}
