<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Orbito\Core\User\Application\User\UseCase\UpdateCurrentUser\UpdateCurrentUserCommand;
use Orbito\Core\User\Domain\User\Exception\InvalidUserName;
use Orbito\Core\User\Domain\User\ValueObject\UserName;

final class UpdateCurrentUserRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $name = ['bail', 'required', 'string', 'max:'.UserName::MAX_LENGTH, 'not_regex:/\x00/'];

        return ['first_name' => $name, 'last_name' => $name];
    }

    /**
     * @throws \LogicException if the validated payload has unexpected types
     * @throws InvalidUserName
     */
    public function command(): UpdateCurrentUserCommand
    {
        $firstName = $this->validated('first_name');
        $lastName = $this->validated('last_name');

        if (!is_string($firstName) || !is_string($lastName)) {
            throw new \LogicException('Expected the validated first and last names to be strings.');
        }

        return new UpdateCurrentUserCommand(
            firstName: UserName::fromString(value: $firstName),
            lastName: UserName::fromString(value: $lastName),
        );
    }
}
