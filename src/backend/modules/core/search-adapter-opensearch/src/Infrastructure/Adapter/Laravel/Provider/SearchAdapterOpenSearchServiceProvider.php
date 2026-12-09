<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine\OpensearchSearchEngine;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;

final class SearchAdapterOpenSearchServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        SearchEngine::class => OpensearchSearchEngine::class,
    ];
}
