<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Contract;

use Orbito\Core\User\Application\User\Exception\CurrentUserIdentityLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserState
{
    /**
     * @throws CurrentUserIdentityLookupFailed
     */
    public function userId(): ?Uuid;
}
