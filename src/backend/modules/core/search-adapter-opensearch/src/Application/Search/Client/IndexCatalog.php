<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

interface IndexCatalog
{
    /**
     * @throws OperationFailed
     */
    public function exists(string $index): bool;
}
