<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception;

use Illuminate\Validation\ValidationException;

final class ApiValidationException extends ValidationException
{
    /**
     * @param array<string, string|list<string>> $messages
     */
    public static function withMessages(array $messages): static
    {
        return parent::withMessages($messages);
    }
}
