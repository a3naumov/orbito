<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Console\Command;

use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;
use Orbito\Shared\Search\Application\Indexing\SearchIndexer;
use Orbito\Shared\Search\Application\Search\SearchProviders;

final class ReindexSearchCommand extends Command
{
    protected $signature = 'search:reindex {type : Registered resource type}';

    protected $description = 'Create the search index and queue existing records for a resource type.';

    public function handle(SearchProviders $providers, SearchIndexer $indexer, SearchIndexScheduler $scheduler, DatabaseManager $db): int
    {
        $type = $this->argument('type');

        if (!is_string($type) || null === ($registration = $providers->find(resource: $type))) {
            $this->error('Unknown search provider.');

            return self::FAILURE;
        }

        $cursor = null;
        $count = 0;

        try {
            $provider = $registration->indexing();
            $indexer->ensure(index: $registration->index());
            $connection = $db->connection();

            while ([] !== ($ids = $provider->idsAfter(cursor: $cursor, limit: 500))) {
                $connection->transaction(static function () use ($scheduler, $type, $ids): void {
                    foreach ($ids as $id) {
                        $scheduler->schedule(resource: $type, id: $id);
                    }
                });
                $count += count($ids);
                $cursor = $ids[array_key_last($ids)];
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Queued %d %s records for indexing.', $count, $type));

        return self::SUCCESS;
    }
}
