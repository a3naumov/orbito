<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\Laravel\Provider;

use Orbito\Integration\User\Adapter\User\UserCredentialVerifierAdapter;
use Orbito\Integration\User\Adapter\User\UserLookupAdapter;
use Orbito\Integration\User\Port\User\UserCredentialVerifier;
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class UserServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        UserLookup::class => UserLookupAdapter::class,
        UserCredentialVerifier::class => UserCredentialVerifierAdapter::class,
    ];

    protected function getModulePath(): string
    {
        return dirname(__DIR__, 4);
    }
}
