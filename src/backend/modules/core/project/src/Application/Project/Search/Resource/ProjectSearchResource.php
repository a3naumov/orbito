<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Search\Resource;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

final readonly class ProjectSearchResource implements SearchResource
{
    public const string TYPE = 'projects';

    public function type(): string
    {
        return self::TYPE;
    }
}
