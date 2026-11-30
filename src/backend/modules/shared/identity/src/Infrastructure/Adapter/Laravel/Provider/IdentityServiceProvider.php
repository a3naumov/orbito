<?php

declare(strict_types=1);

namespace Orbito\Shared\Identity\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Infrastructure\Identifier\Adapter\Ramsey\RamseyUuidGenerator;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        UuidGenerator::class => RamseyUuidGenerator::class,
    ];
}
