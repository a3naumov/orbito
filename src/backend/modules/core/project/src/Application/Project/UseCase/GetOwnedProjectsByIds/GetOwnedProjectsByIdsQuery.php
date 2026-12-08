<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\GetOwnedProjectsByIds;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class GetOwnedProjectsByIdsQuery
{
    /**
     * @param list<Uuid> $ids
     */
    public function __construct(
        public array $ids,
        public Uuid $userId,
    ) {
    }
}
