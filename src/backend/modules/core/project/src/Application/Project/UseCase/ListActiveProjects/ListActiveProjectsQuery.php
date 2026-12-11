<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListActiveProjects;

final readonly class ListActiveProjectsQuery
{
    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public int $batchSize = 500,
    ) {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException('The project batch size must be positive.');
        }
    }
}
