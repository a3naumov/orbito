<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Tests\Feature\Infrastructure\Outbox\Adapter\Laravel;

use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\Persistence\OutboxStore;

final class OutboxQueueTest extends TestCase
{
    use RefreshDatabase;

    public function testWritesAnAfterCommitJobInsideTheCurrentTransaction(): void
    {
        DB::beginTransaction();

        try {
            $id = Queue::connection('outbox')->pushOn('default', new JobMarkedAfterCommit());
            $this->assertDatabaseHas('queue_outbox', ['id' => $id, 'queue' => 'default']);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('queue_outbox', 0);
    }

    public function testPublishesThroughTheConfiguredQueueConnection(): void
    {
        $this->app['config']->set('queue.connections.outbox.publish_to', 'delivery');
        $this->app->make(OutboxStore::class)->add(queue: 'default', payload: 'stored payload', delay: 0);
        $transport = $this->createMock(QueueContract::class);
        $transport->expects(self::once())->method('pushRaw')->with('stored payload', 'default')->willReturn('queued');
        $this->mock(QueueManager::class)->shouldReceive('connection')->once()->with('delivery')->andReturn($transport);

        $this->artisan('queue:publish-outbox', ['--once' => true])->assertSuccessful();
        $this->assertDatabaseCount('queue_outbox', 0);
    }

    public function testKeepsTheEntryWhenPublicationIsNotAcknowledged(): void
    {
        $this->app['config']->set('queue.connections.outbox.publish_to', null);
        $id = $this->app->make(OutboxStore::class)->add(queue: 'default', payload: 'stored payload', delay: 0);
        $transport = self::createConfiguredStub(QueueContract::class, ['pushRaw' => null]);
        $queues = $this->mock(QueueManager::class);
        $queues->shouldReceive('getDefaultDriver')->once()->andReturn('delivery');
        $queues->shouldReceive('connection')->once()->with('delivery')->andReturn($transport);

        $this->artisan('queue:publish-outbox', ['--once' => true])->assertSuccessful();
        $this->assertDatabaseHas('queue_outbox', ['id' => $id, 'attempts' => 1, 'payload' => 'stored payload']);
    }

    public function testKeepsTheEntryWhenTheConnectionThrows(): void
    {
        $this->app['config']->set('queue.connections.outbox.publish_to', 'delivery');
        $id = $this->app->make(OutboxStore::class)->add(queue: 'default', payload: 'stored payload', delay: 0);
        $transport = $this->createStub(QueueContract::class);
        $transport->method('pushRaw')->willThrowException(new \RuntimeException('Delivery failed.'));
        $this->mock(QueueManager::class)->shouldReceive('connection')->once()->with('delivery')->andReturn($transport);

        $this->artisan('queue:publish-outbox', ['--once' => true])->assertSuccessful();
        $this->assertDatabaseHas('queue_outbox', ['id' => $id, 'attempts' => 1, 'payload' => 'stored payload']);
    }
}

final class JobMarkedAfterCommit implements ShouldQueueAfterCommit
{
    public function handle(): void
    {
    }
}
