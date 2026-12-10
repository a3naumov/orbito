<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusCheck;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusCheck;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexStatus;

final readonly class IndexExistenceCheck implements IndexStatusCheck
{
    public function __construct(
        private IndexCatalog $catalog,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function check(OpenSearchResource $resource): ?IndexStatus
    {
        if ($this->catalog->exists(index: $resource->indexDefinition->index)) {
            return null;
        }

        return IndexStatus::NotCreated;
    }
}
