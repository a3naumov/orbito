<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Project;

use Orbito\Core\Project\Application\User\Contract\ProjectUserValidator;
use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectUser;
use Orbito\Integration\User\Port\User\Exception\UserLookupFailed;
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectUserValidatorAdapter implements ProjectUserValidator
{
    public function __construct(
        private UserLookup $users,
    ) {
    }

    public function validate(Uuid $userId): void
    {
        try {
            $exists = $this->users->exists(id: $userId);
        } catch (UserLookupFailed $exception) {
            throw new ProjectUserLookupFailed(message: 'Could not validate the project user.', previous: $exception);
        }

        if (!$exists) {
            throw new InvalidProjectUser(message: 'The selected user does not exist.');
        }
    }
}
