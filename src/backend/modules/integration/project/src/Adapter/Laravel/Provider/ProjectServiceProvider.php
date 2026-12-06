<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Laravel\Provider;

use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Integration\Project\Adapter\Project\ProjectLookupAdapter;
use Orbito\Integration\Project\Adapter\Project\ProjectUserStateAdapter;
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        ProjectLookup::class => ProjectLookupAdapter::class,
        UserState::class => ProjectUserStateAdapter::class,
    ];

    protected function getModulePath(): string
    {
        return dirname(__DIR__, 4);
    }
}
