<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Tests\Fixtures\Messages\Invalid;

use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;

#[AsQueueMessageHandler]
final readonly class UntypedHandler
{
    public function handle($message): void
    {
    }
}
