<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Contract;

interface CompromisedPasswordChecker
{
    /**
     * Return true when the password is confirmed to have appeared in a breach.
     */
    public function isCompromised(#[\SensitiveParameter] string $password): bool;
}
