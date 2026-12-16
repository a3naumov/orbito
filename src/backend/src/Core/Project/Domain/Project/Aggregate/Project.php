<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\Aggregate;

use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;

final class Project
{
    private function __construct(
        public readonly ProjectId $id,
        public private(set) ProjectName $name,
    ) {
    }

    public static function create(ProjectId $id, ProjectName $name): self
    {
        return new self($id, $name);
    }

    public static function reconstitute(ProjectId $id, ProjectName $name): self
    {
        return new self($id, $name);
    }

    public function rename(ProjectName $name): void
    {
        $this->name = $name;
    }
}
