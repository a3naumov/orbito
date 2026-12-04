<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Password\Rule;

use Orbito\Core\User\Application\User\Contract\CompromisedPasswordChecker;
use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class NotCompromisedPassword implements PasswordRule
{
    public function __construct(
        private CompromisedPasswordChecker $checker,
    ) {
    }

    public function violation(#[\SensitiveParameter] string $password): ?string
    {
        return $this->checker->isCompromised(password: $password)
            ? 'The given password has appeared in a data leak. Please choose a different password.'
            : null;
    }
}
