<?php

declare(strict_types=1);

namespace App\Tests\Integration\Core\Task\Infrastructure\Task\Persistence\Doctrine\Repository;

use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskDoesNotExist;
use App\Core\Task\Domain\Task\Exception\TaskIdAlreadyExists;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Mapper\TaskMapper;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Repository\DoctrineTaskRepository;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineTaskRepositoryTest extends KernelTestCase
{
    private DoctrineTaskRepository $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tasks = new DoctrineTaskRepository(
            self::getContainer()->get(Connection::class),
            new TaskMapper(),
        );
    }

    #[Test]
    public function rejectsDuplicateTaskId(): void
    {
        $task = self::createTask();
        $this->tasks->add($task);

        $this->expectException(TaskIdAlreadyExists::class);

        $this->tasks->add(Task::create($task->id, new TaskTitle('Another task')));
    }

    #[Test]
    public function persistsRenamedTask(): void
    {
        $task = self::createTask();
        $this->tasks->add($task);

        $task->rename(new TaskTitle('Review tests'));
        $this->tasks->update($task);

        $found = $this->tasks->findById($task->id);

        self::assertNotNull($found);
        self::assertSame('Review tests', $found->title->value);
    }

    #[Test]
    public function addsAndFindsTaskById(): void
    {
        $task = self::createTask();
        $this->tasks->add($task);

        $found = $this->tasks->findById($task->id);

        self::assertNotNull($found);
        self::assertTrue($found->id->equals($task->id));
        self::assertSame('Write tests', $found->title->value);
    }

    #[Test]
    public function rejectsUpdateWhenTaskDoesNotExist(): void
    {
        $task = self::createTask();

        $this->expectException(TaskDoesNotExist::class);

        $this->tasks->update($task);
    }

    #[Test]
    public function deletesOnlyTheSpecifiedTask(): void
    {
        $task = self::createTask();
        $other = Task::create(
            id: new TaskId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c073990')),
            title: $task->title,
        );

        $this->tasks->add($task);
        $this->tasks->add($other);

        $this->tasks->delete($task);

        self::assertNull($this->tasks->findById($task->id));
        self::assertNotNull($this->tasks->findById($other->id));
    }

    #[Test]
    public function rejectsDeleteWhenTaskDoesNotExist(): void
    {
        $task = self::createTask();

        $this->expectException(TaskDoesNotExist::class);

        $this->tasks->delete($task);
    }

    #[Test]
    public function returnsNullWhenTaskDoesNotExist(): void
    {
        $this->tasks->add(self::createTask());
        $missingId = new TaskId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c073990'));

        self::assertNull($this->tasks->findById($missingId));
    }

    private static function createTask(): Task
    {
        return Task::create(
            id: new TaskId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f')),
            title: new TaskTitle('Write tests'),
        );
    }
}
