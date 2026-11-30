<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class ApiHttpException extends HttpException
{
    public function __construct(
        int $statusCode,
        public readonly string $errorCode,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($statusCode, $message, $previous);
    }
}
