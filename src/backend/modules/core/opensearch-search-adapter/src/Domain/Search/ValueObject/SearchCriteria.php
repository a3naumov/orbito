<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

final readonly class SearchCriteria
{
    /**
     * @param non-empty-list<TextMatch>  $matches
     * @param array<string, bool|string> $filters
     */
    public function __construct(
        public array $matches,
        public array $filters,
    ) {
    }
}
