<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ReindexIndices;

final readonly class ReindexIndicesCommand
{
    /**
     * @param list<string> $resources resource types to reindex, or an empty list for all resources
     */
    public function __construct(
        public array $resources,
    ) {
    }
}
