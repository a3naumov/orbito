<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\V1\Request;

use Illuminate\Foundation\Http\FormRequest;
use Orbito\Core\User\Application\User\UseCase\RegisterUser\RegisterUserCommand;

final class RegisterUserRequest extends FormRequest
{
    /**
     * @return array<string, list<string|\Closure>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string'],
            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                static function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('The password must be at most 72 bytes and cannot contain a null byte.');
                    }
                },
            ],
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
