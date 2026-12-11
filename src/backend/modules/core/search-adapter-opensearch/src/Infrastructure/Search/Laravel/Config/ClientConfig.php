<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Config;

use Illuminate\Config\Repository;

final readonly class ClientConfig
{
    public function __construct(
        private Repository $config,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function url(): string
    {
        $url = $this->config->get('opensearch.url');

        if (!is_string($url) || '' === trim($url)) {
            throw new \InvalidArgumentException('The opensearch.url config value must be a non-empty string.');
        }

        return $url;
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function connectTimeout(): float
    {
        return $this->readTimeout(key: 'opensearch.connect_timeout');
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function timeout(): float
    {
        return $this->readTimeout(key: 'opensearch.timeout');
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function readTimeout(string $key): float
    {
        $value = $this->config->get($key);
        $timeout = is_numeric($value) ? (float) $value : null;

        if (null === $timeout || !is_finite($timeout) || $timeout < 0.0) {
            throw new \InvalidArgumentException('The '.$key.' config value must be a finite, non-negative number of seconds.');
        }

        return $timeout;
    }
}
