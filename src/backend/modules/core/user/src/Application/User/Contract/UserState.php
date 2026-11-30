<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Contract;

use Orbito\Core\User\Application\User\Exception\InvalidUserIdentifier;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserState
{
    /**
     * @throws InvalidUserIdentifier
     */
    public function userId(): ?Uuid;
}
