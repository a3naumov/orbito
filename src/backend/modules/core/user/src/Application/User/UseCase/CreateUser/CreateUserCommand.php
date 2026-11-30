<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\CreateUser;

final readonly class CreateUserCommand
{
    public function __construct(
        public string $email,
    ) {
    }
}
