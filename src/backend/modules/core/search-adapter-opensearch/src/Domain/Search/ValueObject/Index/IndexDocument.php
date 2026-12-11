<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

/**
 * @template-covariant TSource of object
 */
final readonly class IndexDocument
{
    /**
     * @param TSource $source
     */
    public function __construct(
        public string $id,
        public object $source,
    ) {
    }
}
