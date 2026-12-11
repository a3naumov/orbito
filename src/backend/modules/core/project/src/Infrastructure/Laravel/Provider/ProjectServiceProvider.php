<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Laravel\Provider;

use Orbito\Core\Project\Application\Project\Change\NullProjectChangeRecorder;
use Orbito\Core\Project\Application\Project\Contract\ProjectChangeRecorder;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\State\UnavailableUserState;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Exception\Mapper\InvalidProjectDescriptionMapper;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Exception\Mapper\InvalidProjectKeyMapper;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Exception\Mapper\InvalidProjectNameMapper;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Exception\Mapper\ProjectKeyAlreadyInUseMapper;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Exception\Mapper\ProjectNotFoundMapper;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Persistence\Eloquent\Repository\EloquentProjectRepository;
use Orbito\Core\Project\Infrastructure\User\Laravel\Exception\Mapper\ProjectAuthenticationRequiredMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Laravel\Exception\Contract\ExceptionMapper;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        ProjectRepository::class => EloquentProjectRepository::class,
    ];

    protected array $fallbackBindings = [
        ProjectChangeRecorder::class => NullProjectChangeRecorder::class,
        UserState::class => UnavailableUserState::class,
    ];

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        InvalidProjectDescriptionMapper::class,
        InvalidProjectKeyMapper::class,
        InvalidProjectNameMapper::class,
        ProjectKeyAlreadyInUseMapper::class,
        ProjectNotFoundMapper::class,
        ProjectAuthenticationRequiredMapper::class,
    ];
}
