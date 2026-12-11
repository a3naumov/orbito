<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Port\User;

use Orbito\Integration\Project\Port\User\Exception\CurrentUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface CurrentUser
{
    /**
     * @throws CurrentUserLookupFailed
     */
    public function userId(): ?Uuid;
}
