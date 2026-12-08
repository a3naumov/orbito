<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Notification;

use Orbito\Core\Project\Application\Project\Contract\ProjectChangeNotifier;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class NullProjectChangeNotifier implements ProjectChangeNotifier
{
    public function changed(Uuid $id): void
    {
    }
}
