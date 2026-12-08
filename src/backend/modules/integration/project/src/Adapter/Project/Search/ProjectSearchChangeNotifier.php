<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Project\Search;

use Orbito\Core\Project\Application\Project\Contract\ProjectChangeNotifier;
use Orbito\Core\Project\Application\Project\Exception\ProjectChangeNotificationFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final readonly class ProjectSearchChangeNotifier implements ProjectChangeNotifier
{
    public function __construct(
        private SearchIndexScheduler $scheduler,
    ) {
    }

    public function changed(Uuid $id): void
    {
        try {
            $this->scheduler->schedule(resource: ProjectSearch::TYPE, id: $id->toString());
        } catch (SearchFailed $exception) {
            throw new ProjectChangeNotificationFailed(message: 'Could not notify project consumers of the change.', previous: $exception);
        }
    }
}
