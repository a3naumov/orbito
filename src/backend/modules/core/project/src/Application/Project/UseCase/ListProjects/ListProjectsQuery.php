<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjects;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;

final readonly class ListProjectsQuery
{
    public function __construct(
        public PageParameters $pagination,
    ) {
    }
}
