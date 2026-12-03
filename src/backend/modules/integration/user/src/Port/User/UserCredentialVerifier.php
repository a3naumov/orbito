<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Port\User;

use Orbito\Integration\User\Port\User\Exception\UserCredentialVerificationFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserCredentialVerifier
{
    /**
     * @throws UserCredentialVerificationFailed
     */
    public function verify(string $email, #[\SensitiveParameter] string $password): ?Uuid;
}
