<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\Project\Application\Project\Search\Resource\ProjectSearchResource;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\State\UnavailableUserState;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\InvalidProjectDescriptionMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\InvalidProjectKeyMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\InvalidProjectNameMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\ProjectKeyAlreadyInUseMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper\ProjectNotFoundMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Repository\EloquentProjectRepository;
use Orbito\Core\Project\Infrastructure\User\Adapter\Laravel\Exception\Mapper\ProjectAuthenticationRequiredMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Search\Application\Search\Exception\DuplicateSearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        ProjectRepository::class => EloquentProjectRepository::class,
    ];

    protected array $fallbackBindings = [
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

    /**
     * @throws DuplicateSearchResource
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();

        $this->app->make(SearchResourceRegistry::class)->register(resource: new ProjectSearchResource());
    }
}
