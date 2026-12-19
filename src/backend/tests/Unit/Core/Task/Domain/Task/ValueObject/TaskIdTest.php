<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Domain\Task\ValueObject;

use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(TaskId::class)]
final class TaskIdTest extends TestCase
{
    #[Test]
    #[TestWith(['017f22e2-79b0-7cc3-98c4-dc0c0c07398f', true], 'same UUID')]
    #[TestWith(['017f22e2-79b0-7cc3-98c4-dc0c0c073980', false], 'different UUID')]
    public function comparesIdentifiersByValue(string $value, bool $expected): void
    {
        $first = new TaskId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f'));
        $second = new TaskId(new UuidV7($value));

        self::assertSame($expected, $first->equals($second));
    }
}
