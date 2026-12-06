<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Infrastructure\Account\Adapter\JwtAuth;

use A3Naumov\JwtAuth\Laravel\Config\GuardConfig;
use A3Naumov\JwtAuth\Laravel\Exception\Auth\UserProviderFailed;
use A3Naumov\JwtAuth\Laravel\Exception\Config\InvalidConfiguration;
use A3Naumov\JwtAuth\Laravel\Exception\Token\TokenVerificationFailed;
use A3Naumov\JwtAuth\Laravel\Guard\JwtGuard;
use Illuminate\Contracts\Auth\Factory;
use Orbito\Core\Auth\Application\Account\Contract\CurrentAccount;
use Orbito\Core\Auth\Application\Account\Exception\CurrentAccountLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class JwtCurrentAccount implements CurrentAccount
{
    public function __construct(
        private Factory $auth,
        private GuardConfig $config,
    ) {
    }

    public function userId(): ?Uuid
    {
        try {
            $user = JwtGuard::configured(auth: $this->auth, config: $this->config)->jwtUser();
        } catch (InvalidConfiguration|TokenVerificationFailed|UserProviderFailed $exception) {
            throw new CurrentAccountLookupFailed(message: 'Could not resolve the authenticated account.', previous: $exception);
        }

        if (null === $user) {
            return null;
        }

        if (!$user instanceof JwtAuthenticatable) {
            throw new CurrentAccountLookupFailed(message: 'The JWT guard returned an unexpected account type.');
        }

        return $user->userId();
    }
}
