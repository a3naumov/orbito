<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query;

final readonly class MatchAllQuery implements QueryClause
{
    /**
     * @return array{match_all: \stdClass}
     */
    public function toArray(): array
    {
        return ['match_all' => new \stdClass()];
    }
}
