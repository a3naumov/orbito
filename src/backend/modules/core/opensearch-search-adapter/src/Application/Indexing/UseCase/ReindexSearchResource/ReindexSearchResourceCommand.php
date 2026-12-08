<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\UseCase\ReindexSearchResource;

final readonly class ReindexSearchResourceCommand
{
    public function __construct(
        public string $resource,
    ) {
    }
}
