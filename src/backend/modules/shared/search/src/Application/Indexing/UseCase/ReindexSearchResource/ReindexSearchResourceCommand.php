<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource;

final readonly class ReindexSearchResourceCommand
{
    public function __construct(
        public string $resource,
    ) {
    }
}
