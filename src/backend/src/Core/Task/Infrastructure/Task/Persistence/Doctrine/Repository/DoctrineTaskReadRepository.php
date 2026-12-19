<?php

declare(strict_types=1);

namespace App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Repository;

use App\Core\Task\Application\Task\Port\Out\TaskReadRepository;
use App\Core\Task\Application\Task\ReadModel\TaskView;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TaskReadRepository::class)]
final readonly class DoctrineTaskReadRepository implements TaskReadRepository
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws DbalException
     */
    public function findById(TaskId $id): ?TaskView
    {
        /** @var array{id: string, title: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT id, title FROM tasks WHERE id = :id',
            ['id' => $id->uuid->value],
        );

        if (false === $row) {
            return null;
        }

        return new TaskView(
            id: $row['id'],
            title: $row['title'],
        );
    }
}
