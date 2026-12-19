<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Application\Task\Command\DeleteTask;

use App\Core\Task\Application\Task\Command\DeleteTask\DeleteTaskCommand;
use App\Core\Task\Application\Task\Command\DeleteTask\DeleteTaskHandler;
use App\Core\Task\Application\Task\Exception\InvalidTaskId;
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

#[CoversClass(DeleteTaskHandler::class)]
final class DeleteTaskHandlerTest extends TestCase
{
    private const string TASK_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    private TaskRepository&MockObject $tasks;
    private DeleteTaskHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tasks = $this->createMock(TaskRepository::class);
        $this->handler = new DeleteTaskHandler($this->tasks);
    }

    #[Test]
    public function deletesExistingTask(): void
    {
        $task = self::createTask();

        $this->tasks->expects(self::once())
            ->method('findById')
            ->with($task->id)
            ->willReturn($task);

        $this->tasks->expects(self::once())
            ->method('delete')
            ->with(self::identicalTo($task));

        $this->handler->execute(new DeleteTaskCommand(self::TASK_ID));
    }

    #[Test]
    public function rejectsInvalidIdBeforeLookup(): void
    {
        $this->tasks->expects(self::never())->method('findById');
        $this->tasks->expects(self::never())->method('delete');

        $this->expectException(InvalidTaskId::class);

        $this->handler->execute(new DeleteTaskCommand('invalid-id'));
    }

    #[Test]
    public function skipsDeleteWhenTaskIsMissing(): void
    {
        $this->tasks->expects(self::once())->method('findById')->willReturn(null);
        $this->tasks->expects(self::never())->method('delete');

        $this->expectException(TaskNotFound::class);

        $this->handler->execute(new DeleteTaskCommand(self::TASK_ID));
    }

    #[Test]
    public function reportsTaskNotFoundWhenDeletedAfterLookup(): void
    {
        $this->tasks->expects(self::once())
            ->method('findById')
            ->willReturn(self::createTask());

        $this->tasks->expects(self::once())
            ->method('delete')
            ->willThrowException(new TaskDoesNotExist());

        $this->expectException(TaskNotFound::class);

        $this->handler->execute(new DeleteTaskCommand(self::TASK_ID));
    }

    private static function createTask(): Task
    {
        return Task::reconstitute(
            id: new TaskId(new UuidV7(self::TASK_ID)),
            title: new TaskTitle('Write tests'),
        );
    }
}
