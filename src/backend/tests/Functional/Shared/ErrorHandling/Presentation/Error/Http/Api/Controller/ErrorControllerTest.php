<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared\ErrorHandling\Presentation\Error\Http\Api\Controller;

use App\Tests\Functional\Assertion\ProblemDetailsAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ErrorControllerTest extends WebTestCase
{
    use ProblemDetailsAssertions;

    #[Test]
    #[TestWith(['GET', '/missing-route', Response::HTTP_NOT_FOUND, 'Not Found'], 'unknown route')]
    #[TestWith(['POST', '/api/healthz', Response::HTTP_METHOD_NOT_ALLOWED, 'Method Not Allowed'], 'wrong method')]
    public function returnsProblemDetails(string $method, string $path, int $status, string $title): void
    {
        $client = self::createClient();

        $client->request($method, $path);

        self::assertProblemDetails($status, $title);

    }

    #[Test]
    public function methodNotAllowedPreservesAllowHeader(): void
    {
        self::createClient()->request('POST', '/api/healthz');

        self::assertResponseHeaderSame('Allow', 'GET');
    }

    #[Test]
    public function internalServerErrorHidesExceptionDetails(): void
    {
        $client = self::createClient();
        $dispatcher = self::getContainer()->get('event_dispatcher');

        $dispatcher->addListener(KernelEvents::CONTROLLER, static function (ControllerEvent $event): void {
            if ($event->isMainRequest()) {
                throw new \RuntimeException('Internal exception details');
            }
        });

        $client->request('GET', '/api/healthz');

        self::assertProblemDetails(Response::HTTP_INTERNAL_SERVER_ERROR, 'Internal Server Error');

    }
}
