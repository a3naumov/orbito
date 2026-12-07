<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Domain\Indexing\ValueObject;

final readonly class SearchDocumentVersion
{
    public function __construct(
        public int $sequenceNumber,
        public int $primaryTerm,
    ) {
    }
}
