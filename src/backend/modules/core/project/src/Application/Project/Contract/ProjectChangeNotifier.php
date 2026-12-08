<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Contract;

use Orbito\Core\Project\Application\Project\Exception\ProjectChangeNotificationFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface ProjectChangeNotifier
{
    /**
     * @throws ProjectChangeNotificationFailed
     */
    public function changed(Uuid $id): void;
}
