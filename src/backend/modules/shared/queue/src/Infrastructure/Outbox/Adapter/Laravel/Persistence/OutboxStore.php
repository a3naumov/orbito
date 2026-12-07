<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Outbox\Adapter\Laravel\Persistence;

use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

final readonly class OutboxStore
{
    private const string TABLE = 'queue_outbox';

    public function __construct(
        private DatabaseManager $database,
    ) {
    }

    public function add(string $queue, string $payload, int $delay): int
    {
        return $this->database->connection()->table(self::TABLE)->insertGetId([
            'queue' => $queue,
            'payload' => $payload,
            'available_at' => Carbon::now()->addSeconds($delay),
        ]);
    }

    /**
     * @param \Closure(string, string): void $publish
     *
     * @throws \Throwable
     */
    public function publishNext(\Closure $publish): bool
    {
        $connection = $this->database->connection();

        return $connection->transaction(static function () use ($connection, $publish): bool {
            $rows = $connection->table(self::TABLE);
            $entry = (clone $rows)->where('available_at', '<=', Carbon::now())
                ->orderBy('available_at')->orderBy('id')->lock('for update skip locked')->first();

            if (null === $entry) {
                return false;
            }

            if (!is_int($entry->id) || !is_int($entry->attempts) || !is_string($entry->queue) || !is_string($entry->payload)) {
                throw new \UnexpectedValueException('Invalid PostgreSQL outbox entry.');
            }

            $row = $rows->where('id', $entry->id);

            try {
                $publish($entry->queue, $entry->payload);
            } catch (\Exception $exception) {
                $attempt = $entry->attempts + 1;
                $row->update(['attempts' => $attempt, 'available_at' => Carbon::now()->addSeconds(min(60, 2 ** min(6, $attempt)))]);
                Log::warning('Could not publish an outbox job.', ['outbox_id' => $entry->id, 'exception' => $exception]);

                return true;
            }

            $row->delete();

            return true;
        });
    }
}
