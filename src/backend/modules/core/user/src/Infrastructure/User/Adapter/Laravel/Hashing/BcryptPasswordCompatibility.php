<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Hashing;

use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class BcryptPasswordCompatibility implements PasswordRule
{
    public function violation(#[\SensitiveParameter] string $password): ?string
    {
        return strlen($password) > 72 || str_contains($password, "\0")
            ? 'The password must be at most 72 bytes and cannot contain a null byte.'
            : null;
    }
}
