<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Pagination\PageWindow;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MatchAllQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\MultiMatchQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Sort\SortCriterion;

final readonly class Body
{
    /**
     * @param list<SortCriterion> $sort
     */
    public function __construct(
        public PageWindow $pagination,
        public MatchAllQuery|MultiMatchQuery $query,
        public array $sort = [],
    ) {
    }

    /**
     * @return array{
     *     from: int,
     *     size: int,
     *     track_total_hits: true,
     *     _source: false,
     *     query: array{match_all: \stdClass}|array{multi_match: array{query: string, fields: list<string>}},
     *     sort?: list<array<string, 'asc'|'desc'>>
     * }
     */
    public function toArray(): array
    {
        $body = [
            'from' => $this->pagination->from,
            'size' => $this->pagination->size,
            'track_total_hits' => true,
            '_source' => false,
            'query' => $this->query->toArray(),
        ];

        if ([] !== $this->sort) {
            $body['sort'] = array_map(
                static fn (SortCriterion $criterion): array => [$criterion->field => $criterion->direction],
                $this->sort,
            );
        }

        return $body;
    }
}
