<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Queue\QueueManager;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka\KafkaBroker;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Laravel\KafkaJob;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Laravel\KafkaQueue;
use Orbito\Core\KafkaQueueAdapter\Presentation\Console\Command\ProvisionKafkaTopicsCommand;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueTransportFailed;

final class KafkaQueueAdapterServiceProvider extends ModuleServiceProvider
{
    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();
        $this->mergeConfigFrom($this->getModulePath().'/config/kafka.php', 'queue.connections.kafka');

        $this->callAfterResolving('queue', static function (QueueManager $queues): void {
            $queues->addConnector('kafka', static fn (): ConnectorInterface => new class implements ConnectorInterface {
                public function connect(array $config): KafkaQueue
                {
                    return new KafkaQueue(
                        broker: app(KafkaBroker::class),
                        dispatchAfterCommit: (bool) ($config['after_commit'] ?? false),
                    );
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

        $this->app['events']->listen(JobTimedOut::class, static function (JobTimedOut $event): void {
            if ($event->job instanceof KafkaJob && !$event->job->isDeletedOrReleased() && !$event->job->hasFailed()) {
                try {
                    $job = $event->job;
                    $backoff = explode(',', (string) ($job->backoff() ?? 0));
                    $job->release((int) $backoff[min($job->attempts() - 1, count($backoff) - 1)]);
                } catch (QueueTransportFailed $exception) {
                    report($exception);
                }
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([ProvisionKafkaTopicsCommand::class]);
        }
    }
}
