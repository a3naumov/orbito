<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Infrastructure\Account\Adapter\JwtAuth;

use A3Naumov\JwtAuth\Laravel\Authenticatable;
use Orbito\Core\Auth\Domain\Account\Entity\AuthenticatableAccount;

final readonly class JwtAuthenticatable implements Authenticatable
{
    public function __construct(
        private AuthenticatableAccount $account,
    ) {
    }

    public function jwtIdentifier(): string
    {
        return $this->account->userId->toString();
    }
}
