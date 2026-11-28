<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Tests\Feature\Presentation\Task\Http\V1\Controller;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use LogicException;

final class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string ENDPOINT = '/api/v1/tasks';
    private const string TASK_ID = '00000000-0000-4000-8000-000000000001';

    public function testCreatesAndReadsTask(): void
    {
        $title = str_repeat('я', 255);
        $response = $this->postJson(self::ENDPOINT, ['title' => '  '.$title.'  ']);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $task = ['id' => $id, 'title' => $title];
        $response->assertExactJson(['data' => $task]);
        $this->assertDatabaseHas('tasks', $task);

        $this->getJson(self::ENDPOINT.'/'.$id)->assertOk()->assertExactJson(['data' => $task]);
    }

    public function testListsTasksInIdentifierOrder(): void
    {
        $first = ['id' => self::TASK_ID, 'title' => 'First task'];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'title' => 'Second task'];
        DB::table('tasks')->insert([$second, $first]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson(['data' => [$first, $second]]);
    }

    public function testUpdatesTaskTitle(): void
    {
        DB::table('tasks')->insert(['id' => self::TASK_ID, 'title' => 'Old title']);
        $task = ['id' => self::TASK_ID, 'title' => 'Updated title'];

        $this->putJson(self::ENDPOINT.'/'.self::TASK_ID, ['title' => '  Updated title  '])
            ->assertOk()
            ->assertExactJson(['data' => $task]);
        $this->assertDatabaseHas('tasks', $task);
    }

    public function testPermanentlyDeletesTaskIdempotently(): void
    {
        DB::table('tasks')->insert(['id' => self::TASK_ID, 'title' => 'Task to delete']);
        $url = self::ENDPOINT.'/'.self::TASK_ID;

        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseMissing('tasks', ['id' => self::TASK_ID]);

        $this->deleteJson($url)->assertNoContent();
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

        $task = ['id' => self::TASK_ID, 'title' => 'Original title'];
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

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();

        if ($this->app->environment('testing') !== true
            || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'orbito_test'
        ) {
            throw new LogicException('Task tests require the orbito_test PostgreSQL database in the testing environment.');
        }
    }
}
