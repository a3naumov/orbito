<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Application\Task\Query\GetTask;

use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Application\Task\Port\Out\TaskReadRepository;
use App\Core\Task\Application\Task\Query\GetTask\GetTaskHandler;
use App\Core\Task\Application\Task\Query\GetTask\GetTaskQuery;
use App\Core\Task\Application\Task\ReadModel\TaskView;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(GetTaskHandler::class)]
final class GetTaskHandlerTest extends TestCase
{
    private const string TASK_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    #[Test]
    public function returnsTaskById(): void
    {
        $view = new TaskView(self::TASK_ID, 'Write tests');

        $tasks = $this->createMock(TaskReadRepository::class);
        $tasks->expects(self::once())
            ->method('findById')
            ->with(new TaskId(new UuidV7(self::TASK_ID)))
            ->willReturn($view);

        $handler = new GetTaskHandler($tasks);
        $result = $handler->execute(new GetTaskQuery(self::TASK_ID));

        self::assertSame($view, $result);
    }

    #[Test]
    public function rejectsInvalidIdBeforeLookingUpTask(): void
    {
        $tasks = $this->createMock(TaskReadRepository::class);
        $tasks->expects(self::never())->method('findById');

        $handler = new GetTaskHandler($tasks);

        $this->expectException(InvalidTaskId::class);

        $handler->execute(new GetTaskQuery('invalid-id'));
    }

    #[Test]
    public function throwsTaskNotFoundWhenRepositoryReturnsNull(): void
    {
        $tasks = $this->createMock(TaskReadRepository::class);
        $tasks->expects(self::once())->method('findById')->willReturn(null);

        $handler = new GetTaskHandler($tasks);

        $this->expectException(TaskNotFound::class);

        $handler->execute(new GetTaskQuery(self::TASK_ID));
    }
}
