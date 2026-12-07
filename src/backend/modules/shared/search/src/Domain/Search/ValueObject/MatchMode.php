<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Domain\Search\ValueObject;

enum MatchMode
{
    case Words;
    case LastWordPrefix;
    case Exact;
    case Prefix;
}
