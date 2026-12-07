<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Config\Repository;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\QueueManager;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueBus;
use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\Console\PublishOutboxCommand;
use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\OutboxQueue;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\LaravelQueueBus;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\QueueMessageHandlers;

final class QueueServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        QueueBus::class => LaravelQueueBus::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();
        $this->app->singleton(QueueMessageHandlers::class);

        if (!$this->app->configurationIsCached()) {
            $config = $this->app->make(Repository::class);
            $queue = require $this->getModulePath().'/config/queue.php';
            $config->set('queue', array_replace_recursive($queue, $config->array('queue')));
        }

        $this->callAfterResolving('queue', static function (QueueManager $queues): void {
            $queues->addConnector('outbox', static fn (): ConnectorInterface => new class implements ConnectorInterface {
                public function connect(array $config): OutboxQueue
                {
                    return app(OutboxQueue::class);
                }
            });
        });
    }

    /**
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([PublishOutboxCommand::class]);
        }
    }
}
