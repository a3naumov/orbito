<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Password;

use Orbito\Core\User\Domain\User\Exception\InvalidPassword;
use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;

final readonly class PasswordPolicy
{
    /**
     * @param list<non-empty-list<PasswordRule>> $groups
     */
    public function __construct(
        private array $groups,
    ) {
    }

    /**
     * @throws InvalidPassword
     */
    public function validate(#[\SensitiveParameter] string $password): void
    {
        foreach ($this->groups as $group) {
            $violations = [];

            foreach ($group as $rule) {
                $violation = $rule->violation(password: $password);

                if (null !== $violation) {
                    $violations[] = $violation;
                }
            }

            if ([] !== $violations) {
                throw new InvalidPassword(violations: $violations);
            }
        }
    }
}
