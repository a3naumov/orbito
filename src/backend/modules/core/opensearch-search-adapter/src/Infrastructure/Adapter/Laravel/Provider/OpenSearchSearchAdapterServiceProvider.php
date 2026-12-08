<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Search\Adapter\OpenSearch\OpenSearchEngine;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;

final class OpenSearchSearchAdapterServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        SearchEngine::class => OpenSearchEngine::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();
        $this->mergeConfigFrom($this->getModulePath().'/config/opensearch.php', 'search.engines.opensearch');
    }
}
