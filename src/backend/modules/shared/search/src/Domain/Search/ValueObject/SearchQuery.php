<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Domain\Search\ValueObject;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;

final readonly class SearchQuery
{
    public function __construct(
        public string $resource,
        public ?string $query,
        public PageParameters $pagination,
        public SortParameters $sorting,
    ) {
    }
}
