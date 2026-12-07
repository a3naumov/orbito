<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Search\Adapter\OpenSearch;

use GuzzleHttp\Middleware;
use Illuminate\Config\Repository;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Psr\Http\Message\RequestInterface;

final readonly class OpenSearchClientFactory
{
    public function __construct(
        private GuzzleClientFactory $factory,
        private Repository $config,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if the configured URL has an unexpected type
     */
    public function create(): Client
    {
        $url = $this->config->string('search.engines.opensearch.url');
        $options = [
            'base_uri' => $url,
            'connect_timeout' => 1,
            'timeout' => 3,
        ];

        $prefix = rtrim(parse_url($url, \PHP_URL_PATH) ?: '', '/');

        if ('' !== $prefix) {
            $options['middleware'] = [
                Middleware::mapRequest(static function (RequestInterface $request) use ($prefix): RequestInterface {
                    $uri = $request->getUri();

                    return $request->withUri($uri->withPath($prefix.$uri->getPath()));
                }),
            ];
        }

        return $this->factory->create($options);
    }
}
