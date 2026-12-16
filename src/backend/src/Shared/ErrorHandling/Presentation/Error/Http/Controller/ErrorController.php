<?php

declare(strict_types=1);

namespace App\Shared\ErrorHandling\Presentation\Error\Http\Controller;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class ErrorController
{
    public function __invoke(FlattenException $exception): JsonResponse
    {
        $status = $exception->getStatusCode();

        return new JsonResponse([
            'type' => 'about:blank',
            'title' => $exception->getStatusText(),
            'status' => $status,
        ], $status, [
            ...$exception->getHeaders(),
            'Content-Type' => 'application/problem+json',
        ]);
    }
}
