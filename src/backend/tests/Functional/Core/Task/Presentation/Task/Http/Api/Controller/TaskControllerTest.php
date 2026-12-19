<?php

declare(strict_types=1);

namespace App\Tests\Functional\Core\Task\Presentation\Task\Http\Api\Controller;

use App\Core\Task\Application\Task\Exception\AbstractTaskApplicationException;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskIdConflict;
use App\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;
use App\Core\Task\Application\Task\Port\In\CreateTaskUseCase;
use App\Tests\Functional\Assertion\ProblemDetailsAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class TaskControllerTest extends WebTestCase
{
    use ProblemDetailsAssertions;

    #[Test]
    public function createsTask(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/tasks', [
            'title' => '  Write tests  ',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $data = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        self::assertEqualsCanonicalizing(['id', 'title'], array_keys($data));
        self::assertInstanceOf(UuidV7::class, Uuid::fromString($data['id']));
        self::assertSame('Write tests', $data['title']);
    }

    #[Test]
    #[TestWith(['{}'], 'missing title')]
    #[TestWith(['{"title":null}'], 'null title')]
    #[TestWith(['{"title":123}'], 'numeric title')]
    #[TestWith(['{"title":""}'], 'empty title')]
    #[TestWith(['{"title":"   "}'], 'whitespace only')]
    #[TestWith(['{"title":"\u00a0"}'], 'non-breaking space')]
    public function rejectsInvalidTaskTitle(string $body): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/tasks', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);

        self::assertProblemDetails(Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Content');
    }

    #[Test]
    #[TestWith(
        ['application/json', '{"title":', Response::HTTP_BAD_REQUEST, 'Bad Request'],
        'malformed JSON',
    )]
    #[TestWith(
        ['text/plain', '{"title":"Write tests"}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE, 'Unsupported Media Type'],
        'unsupported content type',
    )]
    public function rejectsInvalidRequestFormat(
        string $contentType,
        string $body,
        int $status,
        string $problemTitle,
    ): void {
        $client = self::createClient();

        $client->request('POST', '/api/tasks', server: [
            'CONTENT_TYPE' => $contentType,
        ], content: $body);

        self::assertProblemDetails($status, $problemTitle);
    }

    #[Test]
    #[TestWith(
        [new InvalidTaskTitle(), Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Content'],
        'invalid title',
    )]
    #[TestWith(
        [new TaskIdConflict(), Response::HTTP_CONFLICT, 'Conflict'],
        'ID conflict',
    )]
    #[TestWith(
        [new TaskIdGenerationFailed(), Response::HTTP_INTERNAL_SERVER_ERROR, 'Internal Server Error'],
        'ID generation failed',
    )]
    public function mapsCreationErrorsToProblemDetails(
        AbstractTaskApplicationException $exception,
        int $status,
        string $problemTitle,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $useCase = $this->createMock(CreateTaskUseCase::class);
        $useCase->expects(self::once())
            ->method('execute')
            ->willThrowException($exception);

        self::getContainer()->set(CreateTaskUseCase::class, $useCase);

        $client->jsonRequest('POST', '/api/tasks', ['title' => 'Write tests']);

        self::assertProblemDetails($status, $problemTitle);
    }

    #[Test]
    public function getsTaskById(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/tasks', [
            'title' => 'Write tests',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $created = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $client->request('GET', '/api/tasks/'.$created['id']);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => $created['id'],
                'title' => 'Write tests',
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
        'missing task',
    )]
    public function returnsProblemDetailsWhenTaskLookupFails(
        string $id,
        int $status,
        string $problemTitle,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $client->request('GET', '/api/tasks/'.$id);

        self::assertProblemDetails($status, $problemTitle);
    }

    #[Test]
    public function renamesTask(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/tasks', ['title' => 'Write tests']);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $created = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $path = '/api/tasks/'.$created['id'];
        $expected = json_encode([
            'id' => $created['id'],
            'title' => 'Review tests',
        ], JSON_THROW_ON_ERROR);

        $client->jsonRequest('PATCH', $path, ['title' => '  Review tests  ']);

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
        'missing task',
    )]
    public function rejectsRenameWhenTaskLookupFails(
        string $id,
        int $status,
        string $problemTitle,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $client->jsonRequest('PATCH', '/api/tasks/'.$id, [
            'title' => 'Review tests',
        ]);

        self::assertProblemDetails($status, $problemTitle);
    }

    #[Test]
    public function rejectsBlankTitleAndKeepsOriginalTask(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/tasks', ['title' => 'Write tests']);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $original = $client->getResponse()->getContent();
        $id = json_decode($original, true, flags: JSON_THROW_ON_ERROR)['id'];
        $path = '/api/tasks/'.$id;

        $client->jsonRequest('PATCH', $path, ['title' => '   ']);

        self::assertProblemDetails(Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Content');

        $client->request('GET', $path);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertJsonStringEqualsJsonString($original, $client->getResponse()->getContent());
    }

    #[Test]
    public function deletesTask(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/tasks', ['title' => 'Write tests']);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $created = json_decode(
            $client->getResponse()->getContent(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $path = '/api/tasks/'.$created['id'];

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
        'missing task',
    )]
    public function rejectsDeleteWhenTaskLookupFails(
        string $id,
        int $status,
        string $problemTitle,
    ): void {
        $client = self::createClient();
        $client->catchExceptions(false);

        $client->request('DELETE', '/api/tasks/'.$id);

        self::assertProblemDetails($status, $problemTitle);
    }
}
