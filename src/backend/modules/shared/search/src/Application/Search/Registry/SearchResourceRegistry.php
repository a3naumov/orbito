<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Registry;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\DuplicateSearchResource;

final class SearchResourceRegistry
{
    public const string TAG = 'search.resources';

    /**
     * @var array<string, SearchResource>
     */
    private array $resources = [];

    /**
     * @param iterable<SearchResource> $resources
     *
     * @throws DuplicateSearchResource
     */
    public function __construct(
        iterable $resources = [],
    ) {
        foreach ($resources as $resource) {
            $this->register(resource: $resource);
        }
    }

    /**
     * @throws DuplicateSearchResource
     */
    public function register(SearchResource $resource): void
    {
        $type = $resource->type();

        if (isset($this->resources[$type])) {
            throw new DuplicateSearchResource(message: 'Search resource already registered: '.$type.'.');
        }

        $this->resources[$type] = $resource;
    }

    public function find(string $type): ?SearchResource
    {
        return $this->resources[$type] ?? null;
    }

    /**
     * @return list<SearchResource>
     */
    public function all(): array
    {
        return array_values($this->resources);
    }
}
