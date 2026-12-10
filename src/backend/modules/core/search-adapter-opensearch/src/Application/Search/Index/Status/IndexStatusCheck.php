<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexStatus;

interface IndexStatusCheck
{
    /**
     * @return IndexStatus|null the status of the detected problem, or null if the check passes
     *
     * @throws OperationFailed
     */
    public function check(OpenSearchResource $resource): ?IndexStatus;
}
