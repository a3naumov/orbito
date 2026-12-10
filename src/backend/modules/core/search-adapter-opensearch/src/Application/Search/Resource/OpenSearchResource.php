<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

final readonly class OpenSearchResource
{
    public function __construct(
        public SearchResource $resource,
        public IndexDefinition $indexDefinition,
    ) {
    }
}
