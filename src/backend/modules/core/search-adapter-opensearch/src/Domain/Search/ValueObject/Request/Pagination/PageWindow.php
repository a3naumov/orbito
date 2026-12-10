<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Pagination;

final readonly class PageWindow
{
    public function __construct(
        public int $from,
        public int $size,
    ) {
    }
}
