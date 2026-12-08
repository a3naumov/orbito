<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Console\Command;

use Illuminate\Console\Command;
use Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceCommand;
use Orbito\Shared\Search\Application\Indexing\UseCase\ReindexSearchResource\ReindexSearchResourceHandler;
use Orbito\Shared\Search\Domain\Indexing\Exception\SearchResourceNotRegistered;

final class ReindexSearchCommand extends Command
{
    protected $signature = 'search:reindex {type : Registered resource type}';

    protected $description = 'Create the search index and queue existing records for a resource type.';

    public function handle(ReindexSearchResourceHandler $handler): int
    {
        $type = $this->argument('type');

        if (!is_string($type)) {
            $this->error('Unknown search provider.');

            return self::FAILURE;
        }

        try {
            $count = $handler->handle(command: new ReindexSearchResourceCommand(resource: $type));
        } catch (SearchResourceNotRegistered) {
            $this->error('Unknown search provider.');

            return self::FAILURE;
        } catch (\Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Queued %d %s records for indexing.', $count, $type));

        return self::SUCCESS;
    }
}
