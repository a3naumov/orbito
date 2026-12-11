<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Laravel\Provider;

use Orbito\Core\Project\Application\Project\Contract\ProjectChangeRecorder;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndexChangeRecorder;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;
use Orbito\Integration\Project\Adapter\Project\ProjectLookupAdapter;
use Orbito\Integration\Project\Adapter\Project\ProjectUserStateAdapter;
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\ModuleKit\Infrastructure\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class ProjectServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        ProjectLookup::class => ProjectLookupAdapter::class,
        ProjectChangeRecorder::class => ProjectIndexChangeRecorder::class,
        UserState::class => ProjectUserStateAdapter::class,
    ];

    protected array $tags = [
        SearchResourceRegistry::TAG => [ProjectSearchResource::class],
    ];
}
