<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;

final readonly class PerformSearchQuery
{
    public function __construct(
        public string $resource,
        public string $text,
        public PageParameters $pagination,
        public SortParameters $sorting,
    ) {
    }
}
