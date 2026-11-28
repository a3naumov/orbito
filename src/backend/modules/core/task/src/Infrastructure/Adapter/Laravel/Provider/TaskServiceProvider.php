<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;
use Orbito\Core\Task\Infrastructure\Adapter\Laravel\Exception\Mapper\InvalidTaskTitleMapper;
use Orbito\Core\Task\Infrastructure\Adapter\Laravel\Exception\Mapper\TaskNotFoundMapper;
use Orbito\Core\Task\Infrastructure\Adapter\Laravel\Persistence\Eloquent\Repository\EloquentTaskRepository;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class TaskServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        TaskRepository::class => EloquentTaskRepository::class,
    ];

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        InvalidTaskTitleMapper::class,
        TaskNotFoundMapper::class,
    ];
}
