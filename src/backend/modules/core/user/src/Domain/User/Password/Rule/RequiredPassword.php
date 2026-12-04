<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Password\Rule;

use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class RequiredPassword implements PasswordRule
{
    public function violation(#[\SensitiveParameter] string $password): ?string
    {
        return '' === trim($password) ? 'The password field is required.' : null;
    }
}
