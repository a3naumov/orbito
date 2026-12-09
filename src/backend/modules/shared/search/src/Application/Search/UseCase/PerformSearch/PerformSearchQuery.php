<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final readonly class PerformSearchQuery
{
    public function __construct(
        public SearchQuery $searchQuery,
    ) {
    }
}
