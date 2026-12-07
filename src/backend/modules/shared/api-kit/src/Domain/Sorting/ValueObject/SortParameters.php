<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Domain\Sorting\ValueObject;

final readonly class SortParameters
{
    /**
     * @param list<SortCriterion> $criteria
     */
    public function __construct(
        public array $criteria = [],
    ) {
    }
}
