<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\RegisterUser;

final readonly class RegisterUserCommand
{
    public function __construct(
        public string $email,
        #[\SensitiveParameter]
        public string $password,
    ) {
    }
}
