<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Password;

use Illuminate\Config\Repository;
use Illuminate\Container\Attributes\Tag;
use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;
use Orbito\Core\User\Domain\User\Password\PasswordPolicy;

final readonly class PasswordRulesBuilder
{
    public const string TAG_PREFIX = 'user.password.rules.';

    /**
     * @param iterable<PasswordRule> $required
     * @param iterable<PasswordRule> $hashing
     * @param iterable<PasswordRule> $strength
     * @param iterable<PasswordRule> $mixedCase
     * @param iterable<PasswordRule> $numbers
     * @param iterable<PasswordRule> $symbols
     * @param iterable<PasswordRule> $uncompromised
     */
    public function __construct(
        private Repository $config,
        #[Tag(self::TAG_PREFIX.'required')]
        private iterable $required,
        #[Tag(self::TAG_PREFIX.'hashing')]
        private iterable $hashing,
        #[Tag(self::TAG_PREFIX.'strength')]
        private iterable $strength,
        #[Tag(self::TAG_PREFIX.'mixed_case')]
        private iterable $mixedCase,
        #[Tag(self::TAG_PREFIX.'numbers')]
        private iterable $numbers,
        #[Tag(self::TAG_PREFIX.'symbols')]
        private iterable $symbols,
        #[Tag(self::TAG_PREFIX.'uncompromised')]
        private iterable $uncompromised,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if the password policy contains unexpected configuration types
     */
    public function build(): PasswordPolicy
    {
        $strength = iterator_to_array($this->strength, preserve_keys: false);

        foreach ([
            'mixed_case' => $this->mixedCase,
            'numbers' => $this->numbers,
            'symbols' => $this->symbols,
        ] as $option => $rules) {
            if ($this->config->boolean('user.password.'.$option)) {
                $strength = [...$strength, ...iterator_to_array($rules, preserve_keys: false)];
            }
        }

        $groups = [
            iterator_to_array($this->required, preserve_keys: false),
            iterator_to_array($this->hashing, preserve_keys: false),
            $strength,
        ];

        if ($this->config->boolean('user.password.uncompromised')) {
            $groups[] = iterator_to_array($this->uncompromised, preserve_keys: false);
        }

        return new PasswordPolicy(groups: $groups);
    }
}
