<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query;

final readonly class MultiMatchQuery implements QueryClause
{
    /**
     * @param list<string> $fields
     */
    public function __construct(
        public string $text,
        public array $fields,
    ) {
    }

    /**
     * @return array{multi_match: array{query: string, fields: list<string>}}
     */
    public function toArray(): array
    {
        return ['multi_match' => ['query' => $this->text, 'fields' => $this->fields]];
    }
}
