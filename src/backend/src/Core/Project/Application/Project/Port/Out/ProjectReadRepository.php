<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Port\Out;

use App\Core\Project\Application\Project\ReadModel\ProjectView;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;

interface ProjectReadRepository
{
    public function findById(ProjectId $id): ?ProjectView;
}
