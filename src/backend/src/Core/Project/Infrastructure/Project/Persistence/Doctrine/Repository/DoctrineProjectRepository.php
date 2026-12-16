<?php

declare(strict_types=1);

namespace App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Repository;

use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectDoesNotExist;
use App\Core\Project\Domain\Project\Exception\ProjectIdAlreadyExists;
use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;
use App\Core\Project\Domain\Project\Port\Out\ProjectRepository;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Mapper\ProjectMapper;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Model\ProjectModel;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ProjectRepository::class)]
final readonly class DoctrineProjectRepository implements ProjectRepository
{
    public function __construct(
        private Connection $connection,
        private ProjectMapper $mapper,
    ) {
    }

    /**
     * @throws DbalException
     * @throws InvalidUuidV7
     * @throws ProjectNameCannotBeBlank
     */
    public function findById(ProjectId $id): ?Project
    {
        /** @var array{id: string, name: string}|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT id, name FROM projects WHERE id = :id',
            ['id' => $id->uuid->value],
        );

        if (false === $row) {
            return null;
        }

        return $this->mapper->toDomain(new ProjectModel(
            id: $row['id'],
            name: $row['name'],
        ));
    }

    /**
     * @throws DbalException
     * @throws ProjectIdAlreadyExists
     */
    public function add(Project $project): void
    {
        $model = $this->mapper->toModel($project);

        $affectedRows = $this->connection->executeStatement(
            <<<'SQL'
            INSERT INTO projects (id, name)
            VALUES (:id, :name)
            ON CONFLICT (id) DO NOTHING
            SQL,
            ['id' => $model->id, 'name' => $model->name],
        );

        if (0 === (int) $affectedRows) {
            throw new ProjectIdAlreadyExists();
        }
    }

    /**
     * @throws DbalException
     * @throws ProjectDoesNotExist
     */
    public function update(Project $project): void
    {
        $model = $this->mapper->toModel($project);

        $affectedRows = $this->connection->executeStatement(
            'UPDATE projects SET name = :name WHERE id = :id',
            ['id' => $model->id, 'name' => $model->name],
        );

        if (0 === (int) $affectedRows) {
            throw new ProjectDoesNotExist();
        }
    }

    /**
     * @throws DbalException
     * @throws ProjectDoesNotExist
     */
    public function delete(Project $project): void
    {
        $affectedRows = $this->connection->executeStatement(
            'DELETE FROM projects WHERE id = :id',
            ['id' => $project->id->uuid->value],
        );

        if (0 === (int) $affectedRows) {
            throw new ProjectDoesNotExist();
        }
    }
}
