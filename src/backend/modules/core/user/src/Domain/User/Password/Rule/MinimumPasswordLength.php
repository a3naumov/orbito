<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Password\Rule;

use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class MinimumPasswordLength implements PasswordRule
{
    public const int DEFAULT_LENGTH = 8;

    public function __construct(
        private int $length = self::DEFAULT_LENGTH,
    ) {
    }

    public function violation(#[\SensitiveParameter] string $password): ?string
    {
        return mb_strlen($password, 'UTF-8') < $this->length
            ? sprintf('The password field must be at least %d characters.', $this->length)
            : null;
    }
}
