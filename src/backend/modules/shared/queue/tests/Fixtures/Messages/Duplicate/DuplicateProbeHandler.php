<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Tests\Fixtures\Messages\Duplicate;

use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;
use Orbito\Shared\Queue\Tests\Fixtures\Messages\Valid\ProbeMessage;

#[AsQueueMessageHandler]
final readonly class DuplicateProbeHandler
{
    public function handle(ProbeMessage $message): void
    {
    }
}
