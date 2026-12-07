<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Domain\Search\ValueObject\Field;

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
