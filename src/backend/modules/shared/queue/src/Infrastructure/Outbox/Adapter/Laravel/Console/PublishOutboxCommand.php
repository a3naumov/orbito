<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\Console;

use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Queue\QueueManager;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueTransportFailed;
use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\OutboxQueue;
use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\Persistence\OutboxStore;

final class PublishOutboxCommand extends Command
{
    protected $signature = 'queue:publish-outbox {--once : Check for one pending outbox entry}';

    protected $description = 'Publish committed outbox jobs to a configured queue connection.';

    public function handle(OutboxStore $store, QueueManager $queues, Repository $config): int
    {
        $connection = $config->get('queue.connections.outbox.publish_to') ?? $queues->getDefaultDriver();

        if (!is_string($connection) || '' === $connection) {
            $this->error('Configure a queue connection for outbox publication.');

            return self::FAILURE;
        }

        $transport = $queues->connection($connection);

        if ($transport instanceof OutboxQueue) {
            $this->error('The outbox cannot publish to another outbox connection.');

            return self::FAILURE;
        }

        $running = true;
        $this->trap([\SIGTERM, \SIGINT], static function () use (&$running): void {
            $running = false;
        });
        $once = (bool) $this->option('once');

        do {
            try {
                $published = $store->publishNext(publish: static function (string $queue, string $payload) use ($transport): void {
                    $jobId = $transport->pushRaw($payload, $queue);

                    if (null === $jobId || false === $jobId) {
                        throw new QueueTransportFailed('Queue connection did not acknowledge an outbox job for '.$queue.'.');
                    }
                });
            } catch (\Throwable $exception) {
                report($exception);

                if ($once) {
                    return self::FAILURE;
                }

                $published = false;
            }

            if (!$once && $running && !$published) {
                sleep(1);
            }
        } while (!$once && $running);

        return self::SUCCESS;
    }
}
