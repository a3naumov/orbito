<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

final readonly class TextMatch
{
    public function __construct(
        public string $field,
        public string $text,
        public MatchMode $mode,
        public float $boost = 1.0,
    ) {
    }
}
