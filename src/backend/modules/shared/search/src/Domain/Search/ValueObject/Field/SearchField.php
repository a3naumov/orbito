<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Domain\Search\ValueObject\Field;

interface SearchField
{
    public function name(): string;

    public function type(): SearchFieldType;
}
