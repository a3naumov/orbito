<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits\Hit;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits\TotalHits;

final readonly class Hits
{
    /**
     * @param list<Hit> $hits
     */
    public function __construct(
        public TotalHits $total,
        public ?float $maxScore,
        public array $hits,
    ) {
    }
}
