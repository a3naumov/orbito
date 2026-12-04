<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Orbito\Core\User\Application\User\UseCase\RegisterUser\RegisterUserCommand;

final class RegisterUserRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @throws \LogicException if the validated payload has unexpected types
     */
    public function command(): RegisterUserCommand
    {
        $email = $this->validated('email');
        $password = $this->validated('password');

        if (!is_string($email) || !is_string($password)) {
            throw new \LogicException('Expected the validated email and password to be strings.');
        }

        return new RegisterUserCommand(email: $email, password: $password);
    }
}
