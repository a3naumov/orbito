<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Application\User\Contract;

use Orbito\Core\Auth\Application\User\Exception\UserAuthenticationFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserAuthenticator
{
    /**
     * @throws UserAuthenticationFailed
     */
    public function isActive(Uuid $id): bool;

    /**
     * @throws UserAuthenticationFailed
     */
    public function verifyCredentials(string $email, #[\SensitiveParameter] string $password): ?Uuid;
}
