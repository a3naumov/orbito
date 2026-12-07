<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Config;

interface ProjectSearchConfig
{
    /**
     * @throws \InvalidArgumentException
     */
    public function indexName(): string;
}
