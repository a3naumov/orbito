<?php

declare(strict_types=1);

namespace App\Tests\Functional\Core\Project\Presentation\Project\Http\Api\Controller;

use App\Core\Project\Application\Project\Exception\AbstractProjectApplicationException;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectIdConflict;
use App\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use App\Core\Project\Application\Project\Port\In\CreateProjectUseCase;
use App\Tests\Functional\Assertion\ProblemDetailsAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class ProjectControllerTest extends WebTestCase
{
    use ProblemDetailsAssertions;

    #[Test]
    public function createsProject(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/projects', [
            'name' => '  Orbito  ',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $data = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        self::assertInstanceOf(UuidV7::class, Uuid::fromString($data['id']));
        self::assertSame('Orbito', $data['name']);
    }

    #[Test]
    #[TestWith(['{}'], 'missing name')]
    #[TestWith(['{"name":null}'], 'null name')]
    #[TestWith(['{"name":123}'], 'numeric name')]
    #[TestWith(['{"name":""}'], 'empty name')]
    #[TestWith(['{"name":"   "}'], 'whitespace only')]
    #[TestWith(['{"name":"\u00a0"}'], 'non-breaking space')]
    public function rejectsInvalidProjectName(string $body): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/projects', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);

        self::assertProblemDetails(Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Content');

    }

    #[Test]
    #[TestWith(
        ['application/json', '{"name":', Response::HTTP_BAD_REQUEST, 'Bad Request'],
        'malformed JSON',
    )]
    #[TestWith(
        ['text/plain', '{"name":"Orbito"}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE, 'Unsupported Media Type'],
        'unsupported content type',
    )]
    public function rejectsInvalidRequestFormat(
        string $contentType,
        string $body,
        int $status,
        string $title,
    ): void {
        $client = self::createClient();

        $client->request('POST', '/api/projects', server: [
            'CONTENT_TYPE' => $contentType,
        ], content: $body);

        self::assertProblemDetails($status, $title);
    }

    #[Test]
    #[TestWith(
        [new InvalidProjectName(), Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Content'],
        'invalid name',
    )]
    #[TestWith(
        [new ProjectIdConflict(), Response::HTTP_CONFLICT, 'Conflict'],
        'ID conflict',
    )]
    #[TestWith(
        [new ProjectIdGenerationFailed(), Response::HTTP_INTERNAL_SERVER_ERROR, 'Internal Server Error'],
        'ID generation failed',
    )]
    public function mapsCreationErrorsToProblemDetails(
        AbstractProjectApplicationException $exception,
        int $status,
        string $title,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $useCase = $this->createMock(CreateProjectUseCase::class);
        $useCase->expects(self::once())
            ->method('execute')
            ->willThrowException($exception);

        self::getContainer()->set(CreateProjectUseCase::class, $useCase);

        $client->jsonRequest('POST', '/api/projects', ['name' => 'Orbito']);

        self::assertProblemDetails($status, $title);
    }

    #[Test]
    public function getsProjectById(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/projects', [
            'name' => 'Orbito',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $created = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $client->request('GET', '/api/projects/'.$created['id']);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => $created['id'],
                'name' => 'Orbito',
            ], JSON_THROW_ON_ERROR),
            $client->getResponse()->getContent(),
        );
    }

    #[Test]
    #[TestWith(
        ['invalid-id', Response::HTTP_BAD_REQUEST, 'Bad Request'],
        'malformed ID',
    )]
    #[TestWith(
        ['017f22e2-79b0-4cc3-98c4-dc0c0c073990', Response::HTTP_BAD_REQUEST, 'Bad Request'],
        'UUIDv4 instead of UUIDv7',
    )]
    #[TestWith(
        ['017f22e2-79b0-7cc3-98c4-dc0c0c073990', Response::HTTP_NOT_FOUND, 'Not Found'],
        'missing project',
    )]
    public function returnsProblemDetailsWhenProjectLookupFails(
        string $id,
        int $status,
        string $title,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $client->request('GET', '/api/projects/'.$id);

        self::assertProblemDetails($status, $title);
    }

    #[Test]
    public function renamesProject(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/projects', ['name' => 'Orbito']);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $created = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $path = '/api/projects/'.$created['id'];
        $expected = json_encode([
            'id' => $created['id'],
            'name' => 'Orbito Board',
        ], JSON_THROW_ON_ERROR);

        $client->jsonRequest('PATCH', $path, ['name' => '  Orbito Board  ']);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertJsonStringEqualsJsonString($expected, $client->getResponse()->getContent());

        $client->request('GET', $path);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertJsonStringEqualsJsonString($expected, $client->getResponse()->getContent());
    }

    #[Test]
    #[TestWith(
        ['invalid-id', Response::HTTP_BAD_REQUEST, 'Bad Request'],
        'malformed ID',
    )]
    #[TestWith(
        ['017f22e2-79b0-7cc3-98c4-dc0c0c073990', Response::HTTP_NOT_FOUND, 'Not Found'],
        'missing project',
    )]
    public function rejectsRenameWhenProjectLookupFails(
        string $id,
        int $status,
        string $title,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $client->jsonRequest('PATCH', '/api/projects/'.$id, [
            'name' => 'Orbito Board',
        ]);

        self::assertProblemDetails($status, $title);
    }


    #[Test]
    public function rejectsBlankNameAndKeepsOriginalProject(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/projects', ['name' => 'Orbito']);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $original = $client->getResponse()->getContent();
        $id = json_decode($original, true, flags: JSON_THROW_ON_ERROR)['id'];
        $path = '/api/projects/'.$id;

        $client->jsonRequest('PATCH', $path, ['name' => '   ']);

        self::assertProblemDetails(Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Content');

        $client->request('GET', $path);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertJsonStringEqualsJsonString($original, $client->getResponse()->getContent());
    }

    #[Test]
    public function deletesProject(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/projects', ['name' => 'Orbito']);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $created = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $path = '/api/projects/'.$created['id'];

        $client->request('DELETE', $path);

        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        self::assertSame('', $client->getResponse()->getContent());

        $client->request('GET', $path);

        self::assertProblemDetails(Response::HTTP_NOT_FOUND, 'Not Found');
    }

    #[Test]
    #[TestWith(
        ['invalid-id', Response::HTTP_BAD_REQUEST, 'Bad Request'],
        'malformed ID',
    )]
    #[TestWith(
        ['017f22e2-79b0-7cc3-98c4-dc0c0c073990', Response::HTTP_NOT_FOUND, 'Not Found'],
        'missing project',
    )]
    public function rejectsDeleteWhenProjectLookupFails(
        string $id,
        int $status,
        string $title,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $client->request('DELETE', '/api/projects/'.$id);

        self::assertProblemDetails($status, $title);
    }
}
