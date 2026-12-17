<?php

declare(strict_types=1);

namespace App\Shared\Health\Presentation\Health\Http\Api\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class HealthController
{
    #[Route('/api/healthz', name: 'app.api.health', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
