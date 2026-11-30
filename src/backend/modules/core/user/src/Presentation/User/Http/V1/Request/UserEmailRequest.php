<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\V1\Request;

use Illuminate\Foundation\Http\FormRequest;

final class UserEmailRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string'],
        ];
    }

    /**
     * @throws \LogicException if the validated email is not a string
     */
    public function validatedEmail(): string
    {
        $email = $this->validated('email');

        if (!is_string($email)) {
            throw new \LogicException('Expected the validated email to be a string.');
        }

        return $email;
    }
}
