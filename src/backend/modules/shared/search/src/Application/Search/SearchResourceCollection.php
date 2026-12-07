<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

/**
 * @template-covariant TResource of SearchResource
 */
final readonly class SearchResourceCollection
{
    /**
     * @param array<array-key, TResource> $resources Resources keyed by document ID
     */
    public function __construct(
        private array $resources,
    ) {
    }

    /**
     * @return TResource|null
     */
    public function find(string $id): ?SearchResource
    {
        return $this->resources[$id] ?? null;
    }
}
