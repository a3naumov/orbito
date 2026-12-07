<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Domain\Sorting\ValueObject;

final readonly class SortCriterion
{
    public function __construct(
        public string $field,
        public SortDirection $direction,
    ) {
    }
}
