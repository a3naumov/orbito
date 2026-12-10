<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits;

final readonly class Hit
{
    /**
     * @param list<scalar|null> $sort
     */
    public function __construct(
        public string $id,
        public string $index,
        public ?float $score,
        public array $sort,
    ) {
    }
}
