<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

interface IndexDocumentSourceResolver
{
    /**
     * @return IndexDocumentSource<object>|null
     *
     * @throws OperationFailed
     */
    public function resolve(OpenSearchResource $resource): ?IndexDocumentSource;
}
