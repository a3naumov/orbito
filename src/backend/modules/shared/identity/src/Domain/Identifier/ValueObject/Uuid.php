<?php

declare(strict_types=1);

namespace Orbito\Shared\Identity\Domain\Identifier\ValueObject;

use InvalidArgumentException;

final readonly class Uuid
{
    private function __construct(
        private string $value,
    ) {
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $value) !== 1) {
            throw new InvalidArgumentException('Invalid UUID format.');
        }

        return new self(value: strtolower($value));
    }

    public function toString(): string
    {
        return $this->value;
    }
}
