<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Application\Search;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchCriteria;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;

final readonly class OpenSearchResourceDefinition
{
    /**
     * @param \Closure(): SearchIndex                                                     $index
     * @param \Closure(string): SearchCriteria                                            $criteria
     * @param \Closure(list<string>, SearchCriteria): array<string, array<string, mixed>> $results  Results keyed by ID
     * @param \Closure(string): (array<string, bool|string|null>|null)                    $document Null for an inactive or missing record
     * @param \Closure(?string, int): list<string>                                        $idsAfter IDs in ascending order, starting strictly after the cursor
     */
    public function __construct(
        public \Closure $index,
        public \Closure $criteria,
        public \Closure $results,
        public \Closure $document,
        public \Closure $idsAfter,
    ) {
    }
}
