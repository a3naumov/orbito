<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

final class SearchResources
{
    /**
     * @var array<string, \Closure(): SearchResource>
     */
    private array $factories = [];

    /**
     * @param \Closure(): SearchResource $factory
     *
     * @throws \LogicException
     */
    public function register(string $type, \Closure $factory): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_-]*\z/', $type) || isset($this->factories[$type])) {
            throw new \LogicException('Invalid or duplicate search resource: '.$type);
        }

        $this->factories[$type] = $factory;
    }

    public function find(string $type): ?SearchResource
    {
        return ($this->factories[$type] ?? null)?->__invoke();
    }
}
