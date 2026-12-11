<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

interface ResourceQueryBuilderResolver
{
    /**
     * @throws OperationFailed
     */
    public function resolve(SearchResource $resource): ResourceQueryBuilder;
}
