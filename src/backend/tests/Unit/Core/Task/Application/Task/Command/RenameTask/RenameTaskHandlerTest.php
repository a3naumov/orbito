<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Application\Task\Command\RenameTask;

use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskCommand;
use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskHandler;
use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskDoesNotExist;
use App\Core\Task\Domain\Task\Port\Out\TaskRepository;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(RenameTaskHandler::class)]
final class RenameTaskHandlerTest extends TestCase
{
    private const string TASK_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    private TaskRepository&MockObject $tasks;
    private RenameTaskHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tasks = $this->createMock(TaskRepository::class);
        $this->handler = new RenameTaskHandler($this->tasks);
    }

    #[Test]
    public function savesRenamedTaskAndReturnsNormalizedTitle(): void
    {
        $task = self::createTask();

        $this->tasks->expects(self::once())
            ->method('findById')
            ->with($task->id)
            ->willReturn($task);

        $this->tasks->expects(self::once())
            ->method('update')
            ->with(self::callback(
                static fn (Task $saved): bool => $saved === $task
                    && 'Review tests' === $saved->title->value,
            ));

        $result = $this->handler->execute(
            new RenameTaskCommand(self::TASK_ID, '  Review tests  '),
        );

        self::assertSame(self::TASK_ID, $result->id);
        self::assertSame('Review tests', $result->title);
    }

    #[Test]
    public function rejectsInvalidIdBeforeLookup(): void
    {
        $this->tasks->expects(self::never())->method('findById');
        $this->tasks->expects(self::never())->method('update');

        $this->expectException(InvalidTaskId::class);

        $this->handler->execute(new RenameTaskCommand('invalid-id', 'Review tests'));
    }

    #[Test]
    public function rejectsBlankTitleBeforeLookup(): void
    {
        $this->tasks->expects(self::never())->method('findById');
        $this->tasks->expects(self::never())->method('update');

        $this->expectException(InvalidTaskTitle::class);

        $this->handler->execute(new RenameTaskCommand(self::TASK_ID, '   '));
    }

    #[Test]
    public function skipsUpdateWhenTaskIsMissing(): void
    {
        $this->tasks->expects(self::once())->method('findById')->willReturn(null);
        $this->tasks->expects(self::never())->method('update');

        $this->expectException(TaskNotFound::class);

        $this->handler->execute(new RenameTaskCommand(self::TASK_ID, 'Review tests'));
    }

    #[Test]
    public function reportsTaskNotFoundWhenDeletedBeforeUpdate(): void
    {
        $this->tasks->expects(self::once())
            ->method('findById')
            ->willReturn(self::createTask());

        $this->tasks->expects(self::once())
            ->method('update')
            ->willThrowException(new TaskDoesNotExist());

        $this->expectException(TaskNotFound::class);

        $this->handler->execute(new RenameTaskCommand(self::TASK_ID, 'Review tests'));
    }

    private static function createTask(): Task
    {
        return Task::reconstitute(
            id: new TaskId(new UuidV7(self::TASK_ID)),
            title: new TaskTitle('Write tests'),
        );
    }
}
