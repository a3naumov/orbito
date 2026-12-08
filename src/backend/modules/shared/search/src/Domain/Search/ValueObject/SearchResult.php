<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Domain\Search\ValueObject;

final readonly class SearchResult
{
    /**
     * @param list<string> $ids   Matching resource IDs in result order
     * @param int          $total Total matches across all pages
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public array $ids,
        public int $total,
    ) {
        if ($total < 0) {
            throw new \InvalidArgumentException('The total number of matches cannot be negative.');
        }
    }
}
