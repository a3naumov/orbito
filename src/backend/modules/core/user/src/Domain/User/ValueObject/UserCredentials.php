<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\ValueObject;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UserCredentials
{
    public function __construct(
        public Uuid $userId,
        #[\SensitiveParameter]
        public string $password,
    ) {
    }
}
