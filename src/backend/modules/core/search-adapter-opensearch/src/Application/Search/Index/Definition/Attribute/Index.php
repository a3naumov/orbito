<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Index
{
    public function __construct(
        public string $name,
    ) {
    }
}
