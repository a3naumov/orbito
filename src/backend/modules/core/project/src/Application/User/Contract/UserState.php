<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\User\Contract;

use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserState
{
    /**
     * @throws ProjectUserLookupFailed
     */
    public function userId(): ?Uuid;
}
