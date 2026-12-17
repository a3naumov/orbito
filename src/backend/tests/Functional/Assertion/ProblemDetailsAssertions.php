<?php

declare(strict_types=1);

namespace App\Tests\Functional\Assertion;

trait ProblemDetailsAssertions
{
    private static function assertProblemDetails(int $status, string $title): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        self::assertJsonStringEqualsJsonString(
            json_encode([
                'type' => 'about:blank',
                'title' => $title,
                'status' => $status,
            ], JSON_THROW_ON_ERROR),
            self::getClient()->getResponse()->getContent(),
        );
    }
}
