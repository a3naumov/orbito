<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Identifier\Infrastructure\Uuid\UuidGenerator;

use App\Shared\Identifier\Infrastructure\Uuid\UuidGenerator\SymfonyUuidGenerator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SymfonyUuidGeneratorTest extends TestCase
{
    #[Test]
    public function generatesDifferentValuesOnConsecutiveCalls(): void
    {
        $generator = new SymfonyUuidGenerator();

        $first = $generator->generate();
        $second = $generator->generate();

        self::assertNotSame($first->value, $second->value);
    }
}
