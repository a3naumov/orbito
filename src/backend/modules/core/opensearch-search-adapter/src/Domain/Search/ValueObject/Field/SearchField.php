<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field;

interface SearchField
{
    public function name(): string;

    public function type(): SearchFieldType;
}
