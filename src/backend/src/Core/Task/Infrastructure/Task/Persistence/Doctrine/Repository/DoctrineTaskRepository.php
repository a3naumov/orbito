<?php

declare(strict_types=1);

namespace App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Repository;

use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskDoesNotExist;
use App\Core\Task\Domain\Task\Exception\TaskIdAlreadyExists;
use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;
use App\Core\Task\Domain\Task\Port\Out\TaskRepository;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Mapper\TaskMapper;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Model\TaskModel;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TaskRepository::class)]
final readonly class DoctrineTaskRepository implements TaskRepository
{
    public function __construct(
        private Connection $connection,
        private TaskMapper $mapper,
    ) {
    }

    /**
     * @throws DbalException
     * @throws InvalidUuidV7
     * @throws TaskTitleCannotBeBlank
     */
    public function findById(TaskId $id): ?Task
    {
        /** @var array{id: string, title: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT id, title FROM tasks WHERE id = :id',
            ['id' => $id->uuid->value],
        );

        if (false === $row) {
            return null;
        }

        return $this->mapper->toDomain(new TaskModel(
            id: $row['id'],
            title: $row['title'],
        ));
    }

    /**
     * @throws DbalException
     * @throws TaskIdAlreadyExists
     */
    public function add(Task $task): void
    {
        $model = $this->mapper->toModel($task);

        $affectedRows = $this->connection->executeStatement(
            <<<'SQL'
            INSERT INTO tasks (id, title)
            VALUES (:id, :title)
            ON CONFLICT (id) DO NOTHING
            SQL,
            ['id' => $model->id, 'title' => $model->title],
        );

        if (0 === (int) $affectedRows) {
            throw new TaskIdAlreadyExists();
        }
    }

    /**
     * @throws DbalException
     * @throws TaskDoesNotExist
     */
    public function update(Task $task): void
    {
        $model = $this->mapper->toModel($task);

        $affectedRows = $this->connection->executeStatement(
            'UPDATE tasks SET title = :title WHERE id = :id',
            ['id' => $model->id, 'title' => $model->title],
        );

        if (0 === (int) $affectedRows) {
            throw new TaskDoesNotExist();
        }
    }

    /**
     * @throws DbalException
     * @throws TaskDoesNotExist
     */
    public function delete(Task $task): void
    {
        $affectedRows = $this->connection->executeStatement(
            'DELETE FROM tasks WHERE id = :id',
            ['id' => $task->id->uuid->value],
        );

        if (0 === (int) $affectedRows) {
            throw new TaskDoesNotExist();
        }
    }
}
