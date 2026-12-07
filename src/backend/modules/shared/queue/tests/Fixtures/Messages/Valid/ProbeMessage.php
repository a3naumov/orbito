<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Tests\Fixtures\Messages\Valid;

use Orbito\Shared\Queue\Application\Queue\Contract\QueueMessage;

final readonly class ProbeMessage implements QueueMessage
{
    public function __construct(
        public string $value,
    ) {
    }
}
