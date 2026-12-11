<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

final readonly class IndexDeletionBatch
{
    /**
     * @param list<string> $ids
     */
    public function __construct(
        public string $index,
        public array $ids,
        public bool $requireAlias = false,
    ) {
    }
}
