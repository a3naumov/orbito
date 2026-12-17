<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Query\GetProject;

use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Application\Project\Port\In\GetProjectUseCase;
use App\Core\Project\Application\Project\Port\Out\ProjectReadRepository;
use App\Core\Project\Application\Project\ReadModel\ProjectView;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class GetProjectHandler implements GetProjectUseCase
{
    public function __construct(
        private ProjectReadRepository $projects,
    ) {
    }

    /**
     * @throws InvalidProjectId
     * @throws ProjectNotFound
     */
    public function execute(GetProjectQuery $query): ProjectView
    {
        try {
            $id = new ProjectId(new UuidV7($query->id));
        } catch (InvalidUuidV7 $e) {
            throw new InvalidProjectId('Project ID must be a valid UUIDv7.', previous: $e);
        }

        $project = $this->projects->findById($id);

        if (null === $project) {
            throw new ProjectNotFound('Project not found.');
        }

        return $project;
    }
}
