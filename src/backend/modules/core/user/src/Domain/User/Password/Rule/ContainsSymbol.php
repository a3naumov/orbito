<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Password\Rule;

use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class ContainsSymbol implements PasswordRule
{
    public function violation(#[\SensitiveParameter] string $password): ?string
    {
        return 1 === preg_match('/[\p{Z}\p{S}\p{P}]/u', $password)
            ? null
            : 'The password field must contain at least one symbol.';
    }
}
