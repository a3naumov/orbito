<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Body;

final readonly class Request
{
    public function __construct(
        public string $index,
        public Body $body,
    ) {
    }
}
