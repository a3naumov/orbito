<?php

declare(strict_types=1);

namespace App\Shared\Identifier\Domain\Uuid\ValueObject;

use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;

final readonly class UuidV7
{
    private const string PATTERN = '/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/';

    public string $value;

    /**
     * @throws InvalidUuidV7
     */
    public function __construct(string $value)
    {
        $value = strtolower($value);

        if (1 !== preg_match(self::PATTERN, $value)) {
            throw new InvalidUuidV7();
        }

        $this->value = $value;
    }
}
