<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

final readonly class SearchResult
{
    /**
     * @param list<string> $ids
     */
    public function __construct(
        public array $ids,
        public int $total,
    ) {
    }
}
