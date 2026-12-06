<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Application\Account\Contract;

use Orbito\Core\Auth\Application\Account\Exception\CurrentAccountLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface CurrentAccount
{
    /**
     * @throws CurrentAccountLookupFailed
     */
    public function userId(): ?Uuid;
}
