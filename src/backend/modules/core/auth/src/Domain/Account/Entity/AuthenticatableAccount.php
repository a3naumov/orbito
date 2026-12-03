<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Domain\Account\Entity;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class AuthenticatableAccount
{
    public function __construct(
        public Uuid $userId,
    ) {
    }
}
