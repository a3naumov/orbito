<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

enum MatchMode
{
    case Words;
    case LastWordPrefix;
    case Exact;
    case Prefix;
}
