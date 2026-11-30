<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\ValueObject;

use Orbito\Core\User\Domain\User\Exception\InvalidUserEmail;

final readonly class UserEmail
{
    private const int MAX_LENGTH = 255;

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * @throws InvalidUserEmail
     */
    public static function fromString(string $value): self
    {
        $value = strtolower(trim($value, " \t\n\r\v\f"));

        if (strlen($value) > self::MAX_LENGTH || false === filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidUserEmail(message: 'The email must be a valid email address of up to 255 characters.');
        }

        return new self(value: $value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
