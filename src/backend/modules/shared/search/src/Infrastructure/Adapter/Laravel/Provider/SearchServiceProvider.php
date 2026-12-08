<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\QueueMessageHandlers;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexBatchScheduler;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;
use Orbito\Shared\Search\Application\Indexing\QueueSearchIndexScheduler;
use Orbito\Shared\Search\Application\Search\SearchResources;
use Orbito\Shared\Search\Infrastructure\Indexing\Adapter\Laravel\LaravelSearchIndexBatchScheduler;
use Orbito\Shared\Search\Infrastructure\Search\Adapter\Laravel\Exception\Mapper\SearchAuthenticationRequiredMapper;
use Orbito\Shared\Search\Infrastructure\Search\Adapter\Laravel\Exception\Mapper\SearchFailedMapper;
use Orbito\Shared\Search\Presentation\Console\Command\ReindexSearchCommand;

final class SearchServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        SearchIndexBatchScheduler::class => LaravelSearchIndexBatchScheduler::class,
        SearchIndexScheduler::class => QueueSearchIndexScheduler::class,
    ];

    protected array $exceptionMappers = [
        SearchAuthenticationRequiredMapper::class,
        SearchFailedMapper::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();
        $this->app->singleton(SearchResources::class);
    }

    /**
     * @throws \LogicException
     * @throws \ReflectionException
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();
        $this->app->make(QueueMessageHandlers::class)->discover(
            directory: $this->getModulePath().'/src/Application/Indexing/UseCase',
            namespace: 'Orbito\\Shared\\Search\\Application\\Indexing\\UseCase',
        );

        if ($this->app->runningInConsole()) {
            $this->commands([ReindexSearchCommand::class]);
        }
    }
}
