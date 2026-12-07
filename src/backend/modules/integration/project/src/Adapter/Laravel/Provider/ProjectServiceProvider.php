<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Laravel\Provider;

use Orbito\Core\Project\Application\Project\Config\ProjectSearchConfig;
use Orbito\Core\Project\Application\Project\Resource\ProjectData;
use Orbito\Core\Project\Application\Project\Search\Index\ProjectSearchIndex;
use Orbito\Core\Project\Application\Project\Search\Mapper\ProjectSearchDataMapper;
use Orbito\Core\Project\Application\Project\Search\Provider\ProjectSearchIndexingProvider;
use Orbito\Core\Project\Application\Project\Search\Provider\ProjectSearchProvider;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Presentation\Project\Http\Resource\ProjectResource;
use Orbito\Integration\Project\Adapter\Project\ProjectLookupAdapter;
use Orbito\Integration\Project\Adapter\Project\ProjectUserStateAdapter;
use Orbito\Integration\Project\Adapter\Project\Search\Config\LaravelProjectSearchConfig;
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Application\Search\SearchResourceRegistration;
use Orbito\Shared\Search\Presentation\Search\Http\Presenter\SearchResourcePresenters;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    protected ?array $configs = ['config/project.php'];

    public array $bindings = [
        ProjectLookup::class => ProjectLookupAdapter::class,
        ProjectSearchConfig::class => LaravelProjectSearchConfig::class,
        UserState::class => ProjectUserStateAdapter::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();

        $this->app->make(SearchProviders::class)->register(
            resource: ProjectSearchIndex::RESOURCE,
            registration: new SearchResourceRegistration(
                index: static fn (): ProjectSearchIndex => app(ProjectSearchIndex::class),
                search: static fn (): ProjectSearchProvider => app(ProjectSearchProvider::class),
                indexing: static fn (): ProjectSearchIndexingProvider => app(ProjectSearchIndexingProvider::class),
                dataMapper: static fn (): ProjectSearchDataMapper => app(ProjectSearchDataMapper::class),
            ),
        );
        $this->app->make(SearchResourcePresenters::class)->register(
            resource: ProjectSearchIndex::RESOURCE,
            dataClass: ProjectData::class,
            present: static fn (ProjectData $data): ProjectResource => new ProjectResource($data),
        );
    }

    protected function getModulePath(): string
    {
        return dirname(__DIR__, 4);
    }
}
