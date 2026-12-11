<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Presentation\Search\Console\Command;

use Illuminate\Console\Command;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ReindexIndices\ReindexIndicesCommand as ReindexCommand;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ReindexIndices\ReindexIndicesHandler;

final class ReindexIndicesCommand extends Command
{
    protected $signature = 'opensearch:indices:reindex {resources? : Comma-separated resource types (defaults to all)}';

    protected $description = 'Reindex OpenSearch indices (placeholder)';

    public function handle(ReindexIndicesHandler $handler): int
    {
        $handler->handle(command: new ReindexCommand(resources: $this->resources()));

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function resources(): array
    {
        $argument = $this->argument('resources');

        return is_string($argument) ? array_map(trim(...), explode(',', $argument)) : [];
    }
}
