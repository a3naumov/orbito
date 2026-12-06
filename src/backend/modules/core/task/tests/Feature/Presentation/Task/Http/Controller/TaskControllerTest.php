<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Tests\Feature\Presentation\Task\Http\Controller;

use DateTimeImmutable;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Core\Task\Application\Project\Contract\TaskProjectValidator;
use Orbito\Core\Task\Application\Project\Validator\UnavailableTaskProjectValidator;

final class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string ENDPOINT = '/api/tasks';
    private const string TASK_ID = '00000000-0000-4000-8000-000000000001';
    private const string PROJECT_ID = '00000000-0000-4000-8000-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(Authenticate::class);
    }

    public function testCreatesAndReadsTask(): void
    {
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        $title = str_repeat('я', 255);
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'name' => 'Project',
            'key' => 'PR',
            'user_id' => '00000000-0000-4000-8000-000000000004',
        ]);
        $response = $this->postJson(self::ENDPOINT, ['title' => '  '.$title.'  '], ['X-Project-Id' => self::PROJECT_ID]);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $task = ['id' => $id, 'title' => $title, 'project_id' => self::PROJECT_ID];
        $response->assertExactJson(['data' => $task]);
        $this->assertDatabaseHas('tasks', [
            ...$task,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
            'deleted_at' => null,
        ]);

        $this->getJson(self::ENDPOINT.'/'.$id)->assertOk()->assertExactJson(['data' => $task]);
    }

    public function testListsTasksInIdentifierOrder(): void
    {
        $first = ['id' => self::TASK_ID, 'title' => 'First task', 'project_id' => self::PROJECT_ID];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'title' => 'Second task', 'project_id' => self::PROJECT_ID];
        DB::table('tasks')->insert([$second, $first]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson(['data' => [$first, $second]]);
    }

    public function testUpdatesTaskTitle(): void
    {
        DB::table('tasks')->insert(['id' => self::TASK_ID, 'title' => 'Old title', 'project_id' => self::PROJECT_ID]);
        $task = ['id' => self::TASK_ID, 'title' => 'Updated title', 'project_id' => self::PROJECT_ID];
        $updatedAt = '2026-01-01 11:00:00';
        $this->travelTo(new DateTimeImmutable($updatedAt.' UTC'));

        $this->putJson(self::ENDPOINT.'/'.self::TASK_ID, ['title' => '  Updated title  '])
            ->assertOk()
            ->assertExactJson(['data' => $task]);
        $this->assertDatabaseHas('tasks', [...$task, 'updated_at' => $updatedAt]);
    }

    public function testSoftDeletesTaskIdempotently(): void
    {
        DB::table('tasks')->insert(['id' => self::TASK_ID, 'title' => 'Task to delete', 'project_id' => self::PROJECT_ID]);
        $url = self::ENDPOINT.'/'.self::TASK_ID;

        $deletedAt = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($deletedAt.' UTC'));
        $this->deleteJson($url)->assertNoContent();
        $this->assertSoftDeleted('tasks', ['id' => self::TASK_ID]);

        $this->travelTo(new DateTimeImmutable('2026-01-01 11:00:00 UTC'));
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseHas('tasks', ['id' => self::TASK_ID, 'deleted_at' => $deletedAt]);
        $this->getJson($url)->assertNotFound();
        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson(['data' => []]);
    }

    public function testReturnsNoContentWhenDeletingUnknownTask(): void
    {
        $this->deleteJson(self::ENDPOINT.'/'.self::TASK_ID)->assertNoContent();
        $this->assertDatabaseCount('tasks', 0);
    }

    public function testRejectsMissingOrNonStringTitle(): void
    {
        $this->postJson(self::ENDPOINT)
            ->assertUnprocessable()
            ->assertExactJson([
                'error' => [
                    'code' => 'validation_failed',
                    'message' => 'The title field is required.',
                    'details' => ['title' => ['The title field is required.']],
                ],
            ]);

        $this->postJson(self::ENDPOINT, ['title' => 42])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.title.0', 'The title field must be a string.');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function testRejectsTitleLongerThan255Characters(): void
    {
        $message = 'Task title must contain 1 to 255 UTF-8 characters and no null bytes.';
        $input = ['title' => str_repeat('я', 256)];
        $error = [
            'error' => [
                'code' => 'validation_failed',
                'message' => $message,
                'details' => ['title' => [$message]],
            ],
        ];

        $this->postJson(self::ENDPOINT, $input)->assertUnprocessable()->assertExactJson($error);
        $this->assertDatabaseCount('tasks', 0);

        $task = ['id' => self::TASK_ID, 'title' => 'Original title', 'project_id' => self::PROJECT_ID];
        DB::table('tasks')->insert($task);
        $this->putJson(self::ENDPOINT.'/'.self::TASK_ID, $input)->assertUnprocessable()->assertExactJson($error);
        $this->assertDatabaseHas('tasks', $task);
    }

    public function testReturnsNotFoundWhenReadingOrUpdatingUnknownTask(): void
    {
        $url = self::ENDPOINT.'/'.self::TASK_ID;
        $error = ['error' => ['code' => 'task_not_found', 'message' => 'Task not found.']];

        $this->getJson($url)->assertNotFound()->assertExactJson($error);
        $this->putJson($url, ['title' => 'New title'])->assertNotFound()->assertExactJson($error);
    }

    public function testRejectsInvalidTaskIdentifier(): void
    {
        $this->deleteJson(self::ENDPOINT.'/invalid-uuid')
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'Not Found']]);
    }

    public function testRejectsMalformedProjectHeader(): void
    {
        $this->postJson(self::ENDPOINT, ['title' => 'Task'], ['X-Project-Id' => 'invalid-uuid'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.project_id.0', 'The X-Project-Id header must be a valid UUID.');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function testRejectsCreationWithoutProjectIntegration(): void
    {
        $this->app->bind(TaskProjectValidator::class, UnavailableTaskProjectValidator::class);

        $this->postJson(self::ENDPOINT, ['title' => 'Task'], ['X-Project-Id' => self::PROJECT_ID])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.project_id.0', 'Project assignment is unavailable. Install the orbito/integration-task Composer package.');
        $this->assertDatabaseCount('tasks', 0);
    }
}
