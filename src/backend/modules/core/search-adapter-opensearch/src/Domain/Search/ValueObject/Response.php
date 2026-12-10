<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Hits;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response\Shards;

final readonly class Response
{
    /**
     * @param non-negative-int $took
     */
    public function __construct(
        public int $took,
        public bool $timedOut,
        public bool $terminatedEarly,
        public Shards $shards,
        public Hits $hits,
    ) {
    }
}
