<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Response;

interface OpenSearchClient
{
    /**
     * @throws OperationFailed
     */
    public function search(Request $request): Response;
}
