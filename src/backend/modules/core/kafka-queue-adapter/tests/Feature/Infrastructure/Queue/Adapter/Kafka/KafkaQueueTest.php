<?php

declare(strict_types=1);

namespace Orbito\Core\KafkaQueueAdapter\Tests\Feature\Infrastructure\Queue\Adapter\Kafka;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka\KafkaBroker;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Kafka\KafkaSubscription;
use Orbito\Core\KafkaQueueAdapter\Infrastructure\Queue\Adapter\Laravel\KafkaQueue;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueBus;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\QueueMessageHandlers;
use Orbito\Shared\Queue\Tests\Fixtures\Messages\Valid\ProbeMessage;

final class KafkaQueueTest extends TestCase
{
    use RefreshDatabase;

    public function testRedeliversUnacknowledgedRecordsAndDeadLettersAfterTheLaravelBackoff(): void
    {
        $brokers = getenv('TEST_KAFKA_BROKERS');
        $prefix = getenv('TEST_KAFKA_TOPIC_PREFIX');

        if (!$brokers || !$prefix) {
            self::markTestSkipped('Set TEST_KAFKA_BROKERS and TEST_KAFKA_TOPIC_PREFIX for Kafka integration tests.');
        }

        $this->app['config']->set([
            'queue.connections.outbox.publish_to' => 'kafka',
            'queue.connections.kafka.brokers' => $brokers,
            'queue.connections.kafka.topic_prefix' => $prefix,
            'queue.connections.kafka.consumer_group' => $prefix.'jobs',
            'queue.failed.driver' => 'null',
        ]);
        $fixtures = base_path('modules/shared/queue/tests/Fixtures/Messages/Valid');
        require_once $fixtures.'/ProbeMessage.php';
        require_once $fixtures.'/ProbeMessageHandler.php';
        $this->app->make(QueueMessageHandlers::class)->discover(
            directory: $fixtures,
            namespace: 'Orbito\\Shared\\Queue\\Tests\\Fixtures\\Messages\\Valid',
        );
        $this->app->make(QueueBus::class)->dispatch(message: new ProbeMessage(value: 'fail'));
        $id = json_decode(DB::table('queue_outbox')->sole()->payload, true, flags: \JSON_THROW_ON_ERROR)['uuid'];
        self::assertSame(0, Artisan::call('queue:publish-outbox', ['--once' => true]));
        $this->assertDatabaseCount('queue_outbox', 0);
        $firstConsumer = new KafkaQueue(broker: $this->app->make(KafkaBroker::class), dispatchAfterCommit: false);
        $firstConsumer->setContainer($this->app);
        $firstConsumer->setConnectionName('kafka');
        $unacknowledged = null;
        $deadline = microtime(true) + 15;

        while (null === $unacknowledged && microtime(true) < $deadline) {
            $unacknowledged = $firstConsumer->pop();
        }

        self::assertNotNull($unacknowledged);
        self::assertSame($id, $unacknowledged->uuid());
        unset($unacknowledged, $firstConsumer);
        gc_collect_cycles();

        $attempts = [];
        $this->app['events']->listen(JobProcessing::class, static function (JobProcessing $event) use (&$attempts, $id): void {
            if ($id === $event->job->uuid()) {
                $attempts[$event->job->attempts()] = time();
            }
        });
        $failedTopic = new KafkaSubscription($this->app->make(KafkaBroker::class), 'default.failed');
        $failed = null;
        $deadline = microtime(true) + 25;

        while (null === $failed && microtime(true) < $deadline) {
            self::assertSame(0, Artisan::call('queue:work', ['connection' => 'kafka', '--once' => true, '--sleep' => 0]));
            $failed = $failedTopic->receive();
        }

        self::assertNotNull($failed);
        $letter = json_decode($failed->payload, true, flags: \JSON_THROW_ON_ERROR);
        $envelope = json_decode($letter['record'], true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame($id, json_decode($envelope['payload'], true, flags: \JSON_THROW_ON_ERROR)['uuid']);
        self::assertSame(2, $envelope['attempt']);
        self::assertSame('Queue integration test failure.', $letter['reason']);
        self::assertSame([1, 2], array_keys($attempts));
        self::assertGreaterThanOrEqual(2, $attempts[2] - $attempts[1]);
        $failedTopic->acknowledge($failed);
    }
}
