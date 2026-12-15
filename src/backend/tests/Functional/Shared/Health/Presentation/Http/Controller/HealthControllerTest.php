<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared\Health\Presentation\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class HealthControllerTest extends WebTestCase
{
    public function testHealthCheckReturnsNoContent(): void
    {
        $client = self::createClient();
        $client->request('GET', '/healthz');

        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        self::assertSame('', $client->getResponse()->getContent());
    }
}
