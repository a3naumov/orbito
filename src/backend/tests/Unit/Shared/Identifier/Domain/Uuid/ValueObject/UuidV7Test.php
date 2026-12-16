<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Identifier\Domain\Uuid\ValueObject;

use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(UuidV7::class)]
final class UuidV7Test extends TestCase
{
    #[Test]
    public function normalizesUppercaseToLowercase(): void
    {
        $uuid = new UuidV7('017F22E2-79B0-7CC3-98C4-DC0C0C07398F');

        self::assertSame('017f22e2-79b0-7cc3-98c4-dc0c0c07398f', $uuid->value);
    }

    #[Test]
    #[TestWith(['017f22e2-79b0-7cc3-88c4-dc0c0c07398f'])]
    #[TestWith(['017f22e2-79b0-7cc3-a8c4-dc0c0c07398f'])]
    #[TestWith(['017f22e2-79b0-7cc3-b8c4-dc0c0c07398f'])]
    public function preservesCanonicalValue(string $value): void
    {
        self::assertSame($value, (new UuidV7($value))->value);
    }

    #[Test]
    #[TestWith([''], 'empty string')]
    #[TestWith(['017f22e2-79b0-4cc3-98c4-dc0c0c07398f'], 'wrong version')]
    #[TestWith(['017f22e2-79b0-7cc3-c8c4-dc0c0c07398f'], 'wrong variant')]
    #[TestWith(['017f22e2-79b0-7cc3-98c4-dc0c0c07398g'], 'non-hex digit')]
    #[TestWith(['017f22e279b07cc398c4dc0c0c07398f'], 'missing hyphens')]
    #[TestWith(["017f22e2-79b0-7cc3-98c4-dc0c0c07398f\n"], 'trailing newline')]
    public function rejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidUuidV7::class);

        new UuidV7($value);
    }
}
