<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Sort;

final readonly class SortCriterion
{
    /**
     * @param 'asc'|'desc' $direction
     */
    public function __construct(
        public string $field,
        public string $direction,
    ) {
    }
}
