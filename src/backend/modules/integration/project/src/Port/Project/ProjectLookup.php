<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Port\Project;

use Orbito\Integration\Project\Port\Project\Exception\ProjectLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface ProjectLookup
{
    /**
     * @throws ProjectLookupFailed
     */
    public function exists(Uuid $id): bool;
}
