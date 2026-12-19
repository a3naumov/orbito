<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Domain\Task\Aggregate;

use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Task::class)]
final class TaskTest extends TestCase
{
    private const string UUID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    #[Test]
    public function createsTaskWithGivenIdAndTitle(): void
    {
        $id = new TaskId(new UuidV7(self::UUID));

        $task = Task::create($id, new TaskTitle('Write tests'));

        self::assertTrue($task->id->equals($id));
        self::assertSame('Write tests', $task->title->value);
    }

    #[Test]
    public function renamesTaskWithoutChangingItsId(): void
    {
        $id = new TaskId(new UuidV7(self::UUID));
        $task = Task::create($id, new TaskTitle('Write tests'));

        $task->rename(new TaskTitle('Review tests'));

        self::assertSame('Review tests', $task->title->value);
        self::assertTrue($task->id->equals($id));
    }
}
