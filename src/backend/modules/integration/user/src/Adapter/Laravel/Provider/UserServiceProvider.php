<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\Laravel\Provider;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Integration\User\Adapter\User\CurrentUserAdapter;
use Orbito\Integration\User\Adapter\User\UserCredentialVerifierAdapter;
use Orbito\Integration\User\Adapter\User\UserLookupAdapter;
use Orbito\Integration\User\Adapter\User\UserStateAdapter;
use Orbito\Integration\User\Port\User\CurrentUser;
use Orbito\Integration\User\Port\User\UserCredentialVerifier;
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class UserServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        CurrentUser::class => CurrentUserAdapter::class,
        UserLookup::class => UserLookupAdapter::class,
        UserCredentialVerifier::class => UserCredentialVerifierAdapter::class,
        UserState::class => UserStateAdapter::class,
    ];

    protected function getModulePath(): string
    {
        return dirname(__DIR__, 4);
    }
}
