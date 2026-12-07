<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Presentation\Console\Command;

use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;

final class ProvisionKafkaTopicsCommand extends Command
{
    protected $signature = 'queue:provision-kafka {--wait : Retry while Kafka starts}';

    protected $description = 'Create any missing Kafka topics for the configured queues.';

    /**
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function handle(Repository $config): int
    {
        $brokers = $config->string('queue.connections.kafka.brokers');
        $prefix = $config->string('queue.connections.kafka.topic_prefix');
        $queues = $config->array('queue.connections.kafka.queues');
        $topics = [];

        foreach ($queues as $queue) {
            if (!is_string($queue) || '' === $queue) {
                $this->error('Kafka queue names must be non-empty strings.');

                return self::FAILURE;
            }

            $topic = $prefix.$queue;
            $topics[] = $topic;
            $topics[] = $topic.'.failed';
        }

        if ([] === $topics) {
            return self::SUCCESS;
        }

        $command = [
            'rpk', 'topic', 'create', '--if-not-exists', '--partitions', '1', '--replicas', '1',
            '--topic-config', 'retention.ms=-1', '--topic-config', 'retention.bytes=-1',
            '--ignore-profile', '-X', 'brokers='.$brokers, '--', ...$topics,
        ];
        $attempts = $this->option('wait') ? 10 : 1;

        for ($attempt = 1; $attempt <= $attempts; ++$attempt) {
            if ($attempt > 1) {
                sleep(1);
            }

            try {
                $result = Process::timeout(8)->run($command);

                if ($result->successful()) {
                    $this->line(trim($result->output()));

                    return self::SUCCESS;
                }

                $failure = trim($result->errorOutput() ?: $result->output());
            } catch (ProcessTimedOutException $exception) {
                $failure = $exception->getMessage();
            }
        }

        $this->error('Could not provision Kafka topics. '.$failure);

        return self::FAILURE;
    }
}
