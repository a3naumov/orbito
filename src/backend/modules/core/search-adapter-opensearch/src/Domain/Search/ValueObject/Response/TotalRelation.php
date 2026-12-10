<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;

enum TotalRelation: string
{
    case Exact = 'eq';
    case LowerBound = 'gte';
}
