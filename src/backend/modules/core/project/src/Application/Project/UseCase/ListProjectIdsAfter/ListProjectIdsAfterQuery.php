<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\ListProjectIdsAfter;

final readonly class ListProjectIdsAfterQuery
{
    public function __construct(
        public ?string $cursor,
        public int $limit,
    ) {
    }
}
