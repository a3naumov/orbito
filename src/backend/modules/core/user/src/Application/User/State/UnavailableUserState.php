<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\State;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UnavailableUserState implements UserState
{
    public function userId(): ?Uuid
    {
        return null;
    }
}
