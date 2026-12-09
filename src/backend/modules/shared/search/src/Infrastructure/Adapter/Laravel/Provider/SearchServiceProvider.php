<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class SearchServiceProvider extends ModuleServiceProvider
{
    public array $singletons = [
        SearchResourceRegistry::class,
    ];
}
