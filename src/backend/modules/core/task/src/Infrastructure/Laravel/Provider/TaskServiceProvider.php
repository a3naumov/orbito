<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Laravel\Provider;

use Orbito\Core\Task\Application\Project\Contract\ProjectState;
use Orbito\Core\Task\Application\Project\Contract\TaskProjectValidator;
use Orbito\Core\Task\Application\Project\Validator\UnavailableTaskProjectValidator;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;
use Orbito\Core\Task\Infrastructure\Project\Laravel\Exception\Mapper\InvalidTaskProjectMapper;
use Orbito\Core\Task\Infrastructure\Project\Laravel\State\RequestProjectState;
use Orbito\Core\Task\Infrastructure\Task\Laravel\Exception\Mapper\InvalidTaskTitleMapper;
use Orbito\Core\Task\Infrastructure\Task\Laravel\Exception\Mapper\TaskNotFoundMapper;
use Orbito\Core\Task\Infrastructure\Task\Laravel\Persistence\Eloquent\Repository\EloquentTaskRepository;
use Orbito\Shared\ModuleKit\Infrastructure\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Laravel\Exception\Contract\ExceptionMapper;

final class TaskServiceProvider extends ModuleServiceProvider
{
    protected ?array $configs = [
        'config/task.php',
    ];

    public array $bindings = [
        TaskRepository::class => EloquentTaskRepository::class,
    ];

    protected array $scopedBindings = [
        ProjectState::class => RequestProjectState::class,
    ];

    protected array $fallbackBindings = [
        TaskProjectValidator::class => UnavailableTaskProjectValidator::class,
    ];

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        InvalidTaskProjectMapper::class,
        InvalidTaskTitleMapper::class,
        TaskNotFoundMapper::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->when(RequestProjectState::class)
            ->needs('$headerName')
            ->giveConfig('task.project_header');
    }
}
