<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Domain\Sorting\ValueObject;

enum SortDirection: string
{
    case Ascending = 'asc';
    case Descending = 'desc';
}
