<?php

declare(strict_types=1);

namespace App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Repository;

use App\Core\Project\Application\Project\Port\Out\ProjectReadRepository;
use App\Core\Project\Application\Project\ReadModel\ProjectView;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ProjectReadRepository::class)]
final readonly class DoctrineProjectReadRepository implements ProjectReadRepository
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * @throws DbalException
     */
    public function findById(ProjectId $id): ?ProjectView
    {
        /** @var array{id: string, name: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT id, name FROM projects WHERE id = :id',
            ['id' => $id->uuid->value],
        );

        if (false === $row) {
            return null;
        }

        return new ProjectView(
            id: $row['id'],
            name: $row['name'],
        );
    }
}
