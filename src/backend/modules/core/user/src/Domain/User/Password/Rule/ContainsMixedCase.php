<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Password\Rule;

use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class ContainsMixedCase implements PasswordRule
{
    public function violation(#[\SensitiveParameter] string $password): ?string
    {
        return 1 === preg_match('/\p{Ll}.*\p{Lu}|\p{Lu}.*\p{Ll}/u', $password)
            ? null
            : 'The password field must contain at least one uppercase and one lowercase letter.';
    }
}
