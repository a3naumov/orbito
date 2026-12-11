<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;

interface IndexManagementClient
{
    /**
     * @throws OperationFailed
     */
    public function create(string $index, IndexDefinition $definition): void;

    /**
     * @throws OperationFailed
     */
    public function refresh(string $index): void;

    /**
     * @throws OperationFailed
     */
    public function switchAlias(string $alias, string $targetIndex): void;
}
