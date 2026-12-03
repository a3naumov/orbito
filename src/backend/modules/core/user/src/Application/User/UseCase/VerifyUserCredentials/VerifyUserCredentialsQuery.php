<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\VerifyUserCredentials;

final readonly class VerifyUserCredentialsQuery
{
    public function __construct(
        public string $email,
        #[\SensitiveParameter]
        public string $password,
    ) {
    }
}
