<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\User\Validator;

use Orbito\Core\Project\Application\User\Contract\ProjectUserValidator;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectUser;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UnavailableProjectUserValidator implements ProjectUserValidator
{
    public function validate(Uuid $userId): void
    {
        throw new InvalidProjectUser(message: 'User assignment is unavailable. Install the orbito/integration-project Composer package.');
    }
}
