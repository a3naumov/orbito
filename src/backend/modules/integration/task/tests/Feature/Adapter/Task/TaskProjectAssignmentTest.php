<?php

declare(strict_types=1);

namespace Orbito\Integration\Task\Tests\Feature\Adapter\Task;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final class TaskProjectAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private const string PROJECTS = '/api/projects';
    private const string TASKS = '/api/tasks';
    private const string TASK_ID = '00000000-0000-4000-8000-000000000001';
    private const string UNKNOWN_PROJECT_ID = '00000000-0000-4000-8000-000000000002';
    private const string USER_ID = '00000000-0000-4000-8000-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(Authenticate::class);

        $this->mock(UserState::class)->shouldReceive('userId')->andReturn(Uuid::fromString(value: self::USER_ID));
    }

    public function testCreatesTaskAssignedToAnActiveProject(): void
    {
        $projectId = $this->createProject(name: 'Project');
        $response = $this->postJson(self::TASKS, ['title' => 'Task'], ['X-Project-Id' => $projectId]);
        $response->assertCreated();

        $taskId = $response->json('data.id');
        self::assertIsString($taskId);
        $task = ['id' => $taskId, 'title' => 'Task', 'project_id' => $projectId];

        $response->assertExactJson(['data' => $task]);
        $this->assertDatabaseHas('tasks', $task);
        $this->getJson(self::TASKS.'/'.$taskId)->assertOk()->assertExactJson(['data' => $task]);
        $this->getJson(self::TASKS)->assertOk()->assertExactJson(['data' => [$task]]);
    }

    public function testReadsTheConfiguredProjectHeaderForEachCreateRequest(): void
    {
        $header = 'X-Task-Project';
        config(['task.project_header' => $header]);

        $firstProjectId = $this->createProject(name: 'First project', key: 'FP');
        $secondProjectId = $this->createProject(name: 'Second project', key: 'SP');

        $this->postJson(self::TASKS, ['title' => 'First task'], [$header => $firstProjectId])
            ->assertCreated()
            ->assertJsonPath('data.project_id', $firstProjectId);

        $this->postJson(
            self::TASKS,
            ['title' => 'Second task', 'project_id' => $firstProjectId],
            [$header => $secondProjectId],
        )
            ->assertCreated()
            ->assertJsonPath('data.project_id', $secondProjectId);

        $this->postJson(
            self::TASKS,
            ['title' => 'Task without a project', 'project_id' => $firstProjectId],
            ['X-Project-Id' => $firstProjectId],
        )
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.project_id.0', 'A project identifier is required.');

        $this->postJson(self::TASKS, ['title' => 'Invalid task'], [$header => 'invalid-uuid'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.project_id.0', 'The X-Task-Project header must be a valid UUID.');
        $this->assertDatabaseCount('tasks', 2);
    }

    public function testUpdatesTitleAndReturnsTheSavedProjectAssignment(): void
    {
        $firstProjectId = $this->createProject(name: 'First project', key: 'FP');
        $secondProjectId = $this->createProject(name: 'Second project', key: 'SP');
        DB::table('tasks')->insert(['id' => self::TASK_ID, 'title' => 'Task', 'project_id' => $firstProjectId]);
        $url = self::TASKS.'/'.self::TASK_ID;

        $this->putJson(
            $url,
            ['title' => 'Renamed task', 'project_id' => $secondProjectId],
            ['X-Project-Id' => $secondProjectId],
        )
            ->assertOk()
            ->assertExactJson([
                'data' => ['id' => self::TASK_ID, 'title' => 'Renamed task', 'project_id' => $firstProjectId],
            ]);

        $this->putJson($url, ['title' => 'Final title'], ['X-Project-Id' => 'invalid-uuid'])
            ->assertOk()
            ->assertExactJson([
                'data' => ['id' => self::TASK_ID, 'title' => 'Final title', 'project_id' => $firstProjectId],
            ]);
        $this->assertDatabaseHas('tasks', ['id' => self::TASK_ID, 'title' => 'Final title', 'project_id' => $firstProjectId]);
    }

    public function testRejectsAssignmentToAnUnknownProject(): void
    {
        $message = 'The selected project does not exist.';
        $error = [
            'error' => [
                'code' => 'validation_failed',
                'message' => $message,
                'details' => ['project_id' => [$message]],
            ],
        ];
        $this->postJson(self::TASKS, ['title' => 'Task'], ['X-Project-Id' => self::UNKNOWN_PROJECT_ID])
            ->assertUnprocessable()
            ->assertExactJson($error);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function testKeepsExistingAssignmentAfterProjectIsSoftDeleted(): void
    {
        $projectId = $this->createProject(name: 'Project to delete');
        DB::table('tasks')->insert(['id' => self::TASK_ID, 'title' => 'Task', 'project_id' => $projectId]);
        $url = self::TASKS.'/'.self::TASK_ID;

        $this->deleteJson(self::PROJECTS.'/'.$projectId)->assertNoContent();
        $this->assertSoftDeleted('projects', ['id' => $projectId]);
        $this->getJson($url)->assertOk()->assertJsonPath('data.project_id', $projectId);
        $this->putJson($url, ['title' => 'Renamed task'])->assertOk()->assertJsonPath('data.project_id', $projectId);

        $this->postJson(self::TASKS, ['title' => 'Another task'], ['X-Project-Id' => $projectId])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.project_id.0', 'The selected project does not exist.');

        $this->assertDatabaseHas('tasks', ['id' => self::TASK_ID, 'title' => 'Renamed task', 'project_id' => $projectId]);
        $this->assertDatabaseCount('tasks', 1);
    }

    public function testReportsProjectLookupFailureAsAServerError(): void
    {
        DB::table('projects')->insert(['id' => self::UNKNOWN_PROJECT_ID, 'name' => '  ', 'key' => 'PR', 'user_id' => self::USER_ID]);

        $this->postJson(self::TASKS, ['title' => 'Task'], ['X-Project-Id' => self::UNKNOWN_PROJECT_ID])
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
        $this->assertDatabaseCount('tasks', 0);
    }

    private function createProject(string $name, string $key = 'PR'): string
    {
        $projectId = $this->postJson(self::PROJECTS, ['name' => $name, 'key' => $key])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($projectId);

        return $projectId;
    }
}
