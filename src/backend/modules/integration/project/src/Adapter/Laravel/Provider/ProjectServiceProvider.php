<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Laravel\Provider;

use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\OpenSearchResource;
use Orbito\Core\Project\Application\Project\Contract\ProjectChangeNotifier;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Integration\Project\Adapter\Project\ProjectLookupAdapter;
use Orbito\Integration\Project\Adapter\Project\ProjectUserStateAdapter;
use Orbito\Integration\Project\Adapter\Project\Search\ProjectSearch;
use Orbito\Integration\Project\Adapter\Project\Search\ProjectSearchChangeNotifier;
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Search\Application\Search\SearchResources;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    protected ?array $configs = ['config/project.php'];

    public array $bindings = [
        ProjectLookup::class => ProjectLookupAdapter::class,
        ProjectChangeNotifier::class => ProjectSearchChangeNotifier::class,
        UserState::class => ProjectUserStateAdapter::class,
    ];

    /**
     * @throws \LogicException
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();

        $this->app->make(SearchResources::class)->register(
            type: ProjectSearch::TYPE,
            factory: static fn (): OpenSearchResource => new OpenSearchResource(
                engine: app(SearchEngine::class),
                definition: app(ProjectSearch::class)->definition(),
            ),
        );
    }

    protected function getModulePath(): string
    {
        return dirname(__DIR__, 4);
    }
}
