<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Tests\Feature\Infrastructure\Queue\Adapter\Laravel;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueBus;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueMessage;
use Orbito\Shared\Queue\Domain\Queue\Exception\QueueDispatchFailed;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\HandleQueuedMessage;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\QueueMessageHandlers;
use Orbito\Shared\Queue\Tests\Fixtures\Messages\Valid\ProbeMessage;

final class QueueBusTest extends TestCase
{
    use RefreshDatabase;

    private const string FIXTURES = __DIR__.'/../../../../../Fixtures/Messages';
    private const string FIXTURE_NAMESPACE = 'Orbito\\Shared\\Queue\\Tests\\Fixtures\\Messages';

    public function testDispatchesAMessageToItsDiscoveredHandler(): void
    {
        $this->discoverProbeHandler();
        $received = new \ArrayObject();
        $this->app->instance(\ArrayObject::class, $received);
        $this->app->make(QueueBus::class)->dispatch(message: new ProbeMessage(value: 'recorded'));
        $entry = DB::table('queue_outbox')->sole();
        self::assertSame('default', $entry->queue);
        $payload = json_decode($entry->payload, true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(ProbeMessage::class, $payload['displayName']);
        self::assertSame(2, $payload['maxTries']);
        self::assertSame(10, $payload['timeout']);
        self::assertSame('2', $payload['backoff']);
        $job = unserialize($payload['data']['command'], ['allowed_classes' => [HandleQueuedMessage::class, ProbeMessage::class]]);
        self::assertInstanceOf(HandleQueuedMessage::class, $job);
        $this->app->call([$job, 'handle']);
        self::assertSame(['recorded'], $received->getArrayCopy());
    }

    public function testRejectsAnUnregisteredMessageBeforeWritingTheOutbox(): void
    {
        try {
            $this->app->make(QueueBus::class)->dispatch(message: new class implements QueueMessage {
            });
            self::fail('Expected an unregistered message to be rejected.');
        } catch (QueueDispatchFailed $exception) {
            self::assertInstanceOf(\LogicException::class, $exception->getPrevious());
            self::assertStringContainsString('No queue handler registered', $exception->getPrevious()->getMessage());
        }

        $this->assertDatabaseCount('queue_outbox', 0);
    }

    public function testRejectsTwoHandlersForTheSameMessage(): void
    {
        $handlers = $this->discoverProbeHandler();
        require_once self::FIXTURES.'/Duplicate/DuplicateProbeHandler.php';
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Multiple queue handlers registered for '.ProbeMessage::class);
        $handlers->discover(directory: self::FIXTURES.'/Duplicate', namespace: self::FIXTURE_NAMESPACE.'\\Duplicate');
    }

    public function testRejectsAnUntypedHandler(): void
    {
        require_once self::FIXTURES.'/Invalid/UntypedHandler.php';
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('UntypedHandler must have a public handle(');
        $this->app->make(QueueMessageHandlers::class)->discover(directory: self::FIXTURES.'/Invalid', namespace: self::FIXTURE_NAMESPACE.'\\Invalid');
    }

    private function discoverProbeHandler(): QueueMessageHandlers
    {
        require_once self::FIXTURES.'/Valid/ProbeMessage.php';
        require_once self::FIXTURES.'/Valid/ProbeMessageHandler.php';
        $handlers = $this->app->make(QueueMessageHandlers::class);
        $handlers->discover(directory: self::FIXTURES.'/Valid', namespace: self::FIXTURE_NAMESPACE.'\\Valid');

        return $handlers;
    }
}
