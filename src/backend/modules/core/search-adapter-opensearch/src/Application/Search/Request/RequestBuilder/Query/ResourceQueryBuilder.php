<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Query\QueryClause;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

interface ResourceQueryBuilder
{
    /**
     * @throws OperationFailed
     */
    public function build(IndexDefinition $definition, SearchQuery $query): QueryClause;
}
