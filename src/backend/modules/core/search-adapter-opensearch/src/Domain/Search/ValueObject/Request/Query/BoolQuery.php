<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query;

final readonly class BoolQuery implements QueryClause
{
    /**
     * @param list<QueryClause> $filter
     */
    public function __construct(
        public QueryClause $must,
        public array $filter,
    ) {
    }

    /**
     * @return array{bool: array{must: list<array<string, mixed>>, filter: list<array<string, mixed>>}}
     */
    public function toArray(): array
    {
        return [
            'bool' => [
                'must' => [$this->must->toArray()],
                'filter' => array_map(static fn (QueryClause $clause): array => $clause->toArray(), $this->filter),
            ],
        ];
    }
}
