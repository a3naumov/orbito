<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Password\Contract;

interface PasswordRule
{
    public function violation(#[\SensitiveParameter] string $password): ?string;
}
