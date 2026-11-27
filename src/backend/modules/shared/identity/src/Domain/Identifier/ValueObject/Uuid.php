<?php

declare(strict_types=1);

namespace Orbito\Shared\Identity\Domain\Identifier\ValueObject;

use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;

final readonly class Uuid
{
    private function __construct(
        private string $value,
    ) {
    }

    /**
     * @throws InvalidUuid
     */
    public static function fromString(string $value): self
    {
        if (1 !== preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $value)) {
            throw new InvalidUuid(message: 'Invalid UUID format.');
        }

        return new self(value: strtolower($value));
    }

    public function toString(): string
    {
        return $this->value;
    }
}
