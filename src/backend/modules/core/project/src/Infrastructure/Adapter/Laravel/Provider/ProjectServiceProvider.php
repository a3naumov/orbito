<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\Project\Application\User\Contract\ProjectUserValidator;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\Validator\UnavailableProjectUserValidator;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\InvalidProjectNameMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\ProjectNotFoundMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Repository\EloquentProjectRepository;
use Orbito\Core\Project\Infrastructure\User\Adapter\Laravel\Exception\Mapper\InvalidProjectUserMapper;
use Orbito\Core\Project\Infrastructure\User\Adapter\Laravel\State\RequestUserState;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    protected ?array $configs = [
        'config/project.php',
    ];

    public array $bindings = [
        ProjectRepository::class => EloquentProjectRepository::class,
    ];

    protected array $scopedBindings = [
        UserState::class => RequestUserState::class,
    ];

    protected array $fallbackBindings = [
        ProjectUserValidator::class => UnavailableProjectUserValidator::class,
    ];

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        InvalidProjectNameMapper::class,
        InvalidProjectUserMapper::class,
        ProjectNotFoundMapper::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->when(RequestUserState::class)
            ->needs('$headerName')
            ->giveConfig('project.user_header');
    }
}
