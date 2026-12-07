<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

interface SearchResource
{
    /**
     * @return array<string, bool|string|null>
     *
     * @throws SearchFailed
     */
    public function toIndexResource(): array;
}
