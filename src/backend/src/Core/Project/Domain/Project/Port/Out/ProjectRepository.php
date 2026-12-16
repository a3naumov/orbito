<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\Port\Out;

use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectDoesNotExist;
use App\Core\Project\Domain\Project\Exception\ProjectIdAlreadyExists;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;

interface ProjectRepository
{
    public function findById(ProjectId $id): ?Project;

    /**
     * @throws ProjectIdAlreadyExists
     */
    public function add(Project $project): void;

    /**
     * @throws ProjectDoesNotExist
     */
    public function update(Project $project): void;

    /**
     * @throws ProjectDoesNotExist
     */
    public function delete(Project $project): void;
}
