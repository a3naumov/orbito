<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\OpenSearchSearchAdapter\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Indexing\Adapter\Laravel\LaravelSearchIndexBatchScheduler;
use Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Search\Adapter\OpenSearch\OpenSearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Presentation\Indexing\Console\Command\ReindexSearchCommand;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;

final class OpenSearchSearchAdapterServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        SearchEngine::class => OpenSearchEngine::class,
        SearchIndexBatchScheduler::class => LaravelSearchIndexBatchScheduler::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();
        $this->mergeConfigFrom($this->getModulePath().'/config/opensearch.php', 'search.engines.opensearch');
    }

    /**
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ReindexSearchCommand::class]);
        }
    }
}
