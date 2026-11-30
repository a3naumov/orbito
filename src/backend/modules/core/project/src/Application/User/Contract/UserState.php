<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\User\Contract;

use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectUser;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserState
{
    /**
     * @throws InvalidProjectUser
     */
    public function userId(): ?Uuid;
}
