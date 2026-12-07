<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel;

use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Queue\InvalidPayloadException;
use Illuminate\Queue\Queue;

abstract class TransportQueue extends Queue implements QueueContract
{
    /**
     * @throws InvalidPayloadException
     */
    public function push($job, $data = '', $queue = null): mixed
    {
        return $this->later(0, $job, $data, $queue);
    }

    /**
     * @throws InvalidPayloadException
     */
    public function later($delay, $job, $data = '', $queue = null): mixed
    {
        $queue ??= 'default';

        return $this->enqueueUsing(
            $job,
            $this->createPayload($job, $queue, $data, $delay),
            $queue,
            $delay,
            fn (string $payload, string $queue): mixed => $this->pushRaw($payload, $queue, ['delay' => $this->secondsUntil($delay)]),
        );
    }

    /**
     * @throws \BadMethodCallException
     */
    public function pendingSize($queue = null): int
    {
        throw new \BadMethodCallException('This queue does not expose its pending job count.');
    }

    /**
     * @throws \BadMethodCallException
     */
    public function size($queue = null): int
    {
        return $this->pendingSize($queue);
    }

    /**
     * @throws \BadMethodCallException
     */
    public function delayedSize($queue = null): int
    {
        throw new \BadMethodCallException('This queue does not expose its delayed job count.');
    }

    /**
     * @throws \BadMethodCallException
     */
    public function reservedSize($queue = null): int
    {
        throw new \BadMethodCallException('This queue does not expose its reserved job count.');
    }

    /**
     * @throws \BadMethodCallException
     */
    public function creationTimeOfOldestPendingJob($queue = null): ?int
    {
        throw new \BadMethodCallException('This queue does not expose the creation time of its oldest pending job.');
    }
}
