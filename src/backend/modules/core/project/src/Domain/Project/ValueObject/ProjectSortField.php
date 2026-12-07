<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\ValueObject;

enum ProjectSortField: string
{
    case Name = 'name';
    case Key = 'key';
}
