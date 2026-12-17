<?php

declare(strict_types=1);

namespace App\Shared\ErrorHandling\Presentation\Error\Http\Api\Response;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ProblemDetailsResponse extends JsonResponse
{
    /**
     * @param array<string, string|list<string>> $headers
     */
    public function __construct(int $status, array $headers = [])
    {
        parent::__construct([
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$status] ?? 'Unknown Status',
            'status' => $status,
        ], $status, [
            ...$headers,
            'Content-Type' => 'application/problem+json',
        ]);
    }
}
