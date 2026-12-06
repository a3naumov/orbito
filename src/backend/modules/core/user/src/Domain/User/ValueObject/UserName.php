<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\ValueObject;

use Orbito\Core\User\Domain\User\Exception\InvalidUserName;

final readonly class UserName
{
    public const int MAX_LENGTH = 100;

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * @throws InvalidUserName
     */
    public static function fromString(string $value): self
    {
        if (str_contains($value, "\0") || !mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidUserName('Names must be valid UTF-8 and contain no null bytes.');
        }

        $value = mb_trim($value, encoding: 'UTF-8');

        if ('' === $value || mb_strlen($value, 'UTF-8') > self::MAX_LENGTH) {
            throw new InvalidUserName('Names must contain 1 to '.self::MAX_LENGTH.' characters.');
        }

        return new self(value: $value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
