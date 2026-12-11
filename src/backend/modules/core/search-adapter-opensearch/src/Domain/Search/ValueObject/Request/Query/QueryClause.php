<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query;

interface QueryClause
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
