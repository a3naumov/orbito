<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\TotalRelation;

final readonly class TotalHits
{
    /**
     * @param non-negative-int $value
     */
    public function __construct(
        public int $value,
        public TotalRelation $relation,
    ) {
    }
}
