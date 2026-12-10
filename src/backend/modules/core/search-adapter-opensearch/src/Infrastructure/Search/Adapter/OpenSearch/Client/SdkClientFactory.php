<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Client;

use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Config\ClientConfig;

final readonly class SdkClientFactory
{
    public function __construct(
        private ClientConfig $config,
        private GuzzleClientFactory $factory,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function create(): Client
    {
        try {
            return $this->factory->create([
                'base_uri' => $this->config->url(),
                'connect_timeout' => $this->config->connectTimeout(),
                'timeout' => $this->config->timeout(),
            ]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not initialize the OpenSearch client.', previous: $exception);
        }
    }
}
