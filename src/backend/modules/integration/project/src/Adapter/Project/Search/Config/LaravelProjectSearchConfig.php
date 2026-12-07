<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Project\Search\Config;

use Illuminate\Config\Repository;
use Orbito\Core\Project\Application\Project\Config\ProjectSearchConfig;

final readonly class LaravelProjectSearchConfig implements ProjectSearchConfig
{
    public function __construct(
        private Repository $config,
    ) {
    }

    public function indexName(): string
    {
        return $this->config->string('project.search.engines.opensearch.index');
    }
}
