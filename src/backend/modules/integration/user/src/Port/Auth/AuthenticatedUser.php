<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Port\Auth;

use Orbito\Integration\User\Port\Auth\Exception\AuthenticatedUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface AuthenticatedUser
{
    /**
     * @throws AuthenticatedUserLookupFailed
     */
    public function userId(): ?Uuid;
}
