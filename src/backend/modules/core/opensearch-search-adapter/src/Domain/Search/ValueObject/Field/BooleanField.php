<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field;

final readonly class BooleanField implements SearchField
{
    public function __construct(
        private string $name,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function type(): SearchFieldType
    {
        return SearchFieldType::Boolean;
    }
}
