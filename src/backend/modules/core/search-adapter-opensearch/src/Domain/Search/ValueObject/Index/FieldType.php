<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

enum FieldType: string
{
    case Text = 'text';
    case Keyword = 'keyword';
}
