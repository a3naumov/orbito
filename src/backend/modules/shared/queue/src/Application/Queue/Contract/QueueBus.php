<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Application\Queue\Contract;

use Orbito\Shared\Queue\Domain\Queue\Exception\QueueDispatchFailed;

interface QueueBus
{
    /**
     * Dispatch through the outbox on the default database connection.
     *
     * @throws QueueDispatchFailed
     */
    public function dispatch(QueueMessage $message): void;
}
