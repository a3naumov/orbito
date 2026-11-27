<?php

declare(strict_types=1);

namespace Orbito\Shared\Identity\Tests\Unit\Domain\Identifier\ValueObject;

use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use PHPUnit\Framework\TestCase;

final class UuidTest extends TestCase
{
    public function testNormalizesUppercaseUuid(): void
    {
        $uuid = Uuid::fromString(value: 'A0B1C2D3-E4F5-4678-90AB-CDEF12345678');

        self::assertSame('a0b1c2d3-e4f5-4678-90ab-cdef12345678', $uuid->toString());
    }

    public function testRejectsInvalidUuid(): void
    {
        $this->expectException(InvalidUuid::class);

        Uuid::fromString(value: 'invalid-uuid');
    }
}
