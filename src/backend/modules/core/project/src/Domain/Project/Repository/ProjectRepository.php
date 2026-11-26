<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\Repository;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface ProjectRepository
{
    public function add(Project $project): void;

    public function find(Uuid $id): ?Project;

    /**
     * @return list<Project>
     */
    public function all(): array;

    public function update(Project $project): bool;

    public function delete(Uuid $id): bool;
}
