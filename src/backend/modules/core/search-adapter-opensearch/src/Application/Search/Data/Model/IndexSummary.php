<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Data\Model;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexStatus;

final readonly class IndexSummary
{
    public function __construct(
        public string $resource,
        public string $name,
        public IndexStatus $status,
    ) {
    }
}
