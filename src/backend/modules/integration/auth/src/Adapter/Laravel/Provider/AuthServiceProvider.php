<?php

declare(strict_types=1);

namespace Orbito\Integration\Auth\Adapter\Laravel\Provider;

use Orbito\Core\Auth\Application\User\Contract\UserAuthenticator;
use Orbito\Integration\Auth\Adapter\Auth\AuthenticatedUserAdapter;
use Orbito\Integration\Auth\Adapter\User\UserAuthenticatorAdapter;
use Orbito\Integration\User\Port\Auth\AuthenticatedUser;
use Orbito\Shared\ModuleKit\Infrastructure\Laravel\Provider\ModuleServiceProvider;

final class AuthServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        UserAuthenticator::class => UserAuthenticatorAdapter::class,
        AuthenticatedUser::class => AuthenticatedUserAdapter::class,
    ];
}
