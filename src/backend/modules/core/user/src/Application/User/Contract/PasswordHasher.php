<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Contract;

use Orbito\Core\User\Application\User\Exception\PasswordHashingFailed;

interface PasswordHasher
{
    /**
     * @throws PasswordHashingFailed
     */
    public function hash(#[\SensitiveParameter] string $password): string;

    /**
     * @throws PasswordHashingFailed
     */
    public function verify(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $hash): bool;
}
