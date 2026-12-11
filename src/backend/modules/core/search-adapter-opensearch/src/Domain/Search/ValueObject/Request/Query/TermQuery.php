<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query;

final readonly class TermQuery implements QueryClause
{
    public function __construct(
        public string $field,
        public string $value,
    ) {
    }

    /**
     * @return array{term: array<string, string>}
     */
    public function toArray(): array
    {
        return ['term' => [$this->field => $this->value]];
    }
}
