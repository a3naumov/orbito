<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field;

enum SearchFieldType: string
{
    case Keyword = 'keyword';
    case Text = 'text';
    case Boolean = 'boolean';
}
