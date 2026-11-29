<?php

declare(strict_types=1);

namespace Orbito\Integration\Task\Adapter\Laravel\Provider;

use Orbito\Core\Task\Application\Project\Contract\TaskProjectValidator;
use Orbito\Integration\Task\Adapter\Task\TaskProjectValidatorAdapter;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class TaskServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        TaskProjectValidator::class => TaskProjectValidatorAdapter::class,
    ];

    protected function getModulePath(): string
    {
        return dirname(__DIR__, 4);
    }
}
