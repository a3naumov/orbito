<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\UpdateProject;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UpdateProjectCommand
{
    public function __construct(
        public Uuid $id,
        public string $name,
        public string $key,
        public ?string $description,
    ) {
    }
}
