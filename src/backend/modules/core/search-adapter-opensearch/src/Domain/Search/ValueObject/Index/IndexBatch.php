<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

/**
 * @template TSource of object
 */
final readonly class IndexBatch
{
    /**
     * @param list<IndexDocument<TSource>> $documents
     */
    public function __construct(
        public string $index,
        public array $documents,
        public bool $requireAlias = false,
    ) {
    }
}
