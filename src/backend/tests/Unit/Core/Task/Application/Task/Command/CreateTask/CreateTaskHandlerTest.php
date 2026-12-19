<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Application\Task\Command\CreateTask;

use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskCommand;
use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskHandler;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskIdConflict;
use App\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;
use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskIdAlreadyExists;
use App\Core\Task\Domain\Task\Port\Out\TaskRepository;
use App\Shared\Identifier\Application\Uuid\Port\Out\UuidGenerator;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CreateTaskHandler::class)]
final class CreateTaskHandlerTest extends TestCase
{
    #[Test]
    public function savesTaskAndReturnsItsIdAndNormalizedTitle(): void
    {
        $uuid = new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f');

        $generator = $this->createStub(UuidGenerator::class);
        $generator->method('generate')->willReturn($uuid);

        $tasks = $this->createMock(TaskRepository::class);
        $tasks->expects(self::once())->method('add')->with(self::callback(
            static fn (Task $task): bool => $uuid->value === $task->id->uuid->value
                && 'Write tests' === $task->title->value,
        ));

        $handler = new CreateTaskHandler($tasks, $generator);
        $result = $handler->execute(new CreateTaskCommand('  Write tests  '));

        self::assertSame($uuid->value, $result->id);
        self::assertSame('Write tests', $result->title);
    }

    #[Test]
    public function rejectsBlankTitleBeforeGeneratingIdOrSavingTask(): void
    {
        $generator = $this->createMock(UuidGenerator::class);
        $generator->expects(self::never())->method('generate');

        $tasks = $this->createMock(TaskRepository::class);
        $tasks->expects(self::never())->method('add');

        $handler = new CreateTaskHandler($tasks, $generator);

        $this->expectException(InvalidTaskTitle::class);

        $handler->execute(new CreateTaskCommand('   '));
    }

    #[Test]
    public function skipsSavingWhenIdGenerationFails(): void
    {
        $generator = $this->createStub(UuidGenerator::class);
        $generator->method('generate')->willThrowException(new InvalidUuidV7());

        $tasks = $this->createMock(TaskRepository::class);
        $tasks->expects(self::never())->method('add');

        $handler = new CreateTaskHandler($tasks, $generator);

        $this->expectException(TaskIdGenerationFailed::class);

        $handler->execute(new CreateTaskCommand('Write tests'));
    }

    #[Test]
    public function reportsConflictWhenTaskIdAlreadyExists(): void
    {
        $uuid = new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f');
        $generator = $this->createStub(UuidGenerator::class);
        $generator->method('generate')->willReturn($uuid);

        $tasks = $this->createMock(TaskRepository::class);
        $tasks->expects(self::once())
            ->method('add')
            ->willThrowException(new TaskIdAlreadyExists());

        $handler = new CreateTaskHandler($tasks, $generator);

        $this->expectException(TaskIdConflict::class);

        $handler->execute(new CreateTaskCommand('Write tests'));
    }
}
