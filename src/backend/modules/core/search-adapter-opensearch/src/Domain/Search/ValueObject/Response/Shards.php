<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;

final readonly class Shards
{
    /**
     * @param non-negative-int $total
     * @param non-negative-int $successful
     * @param non-negative-int $skipped
     * @param non-negative-int $failed
     */
    public function __construct(
        public int $total,
        public int $successful,
        public int $skipped,
        public int $failed,
    ) {
    }
}
