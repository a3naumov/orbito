<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Presentation\Task\Http\V1\Controller;

use Illuminate\Http\Request;
use Orbito\Core\Task\Application\Task\UseCase\CreateTask\CreateTaskCommand;
use Orbito\Core\Task\Application\Task\UseCase\CreateTask\CreateTaskHandler;
use Orbito\Core\Task\Application\Task\UseCase\DeleteTask\DeleteTaskCommand;
use Orbito\Core\Task\Application\Task\UseCase\DeleteTask\DeleteTaskHandler;
use Orbito\Core\Task\Application\Task\UseCase\GetTask\GetTaskHandler;
use Orbito\Core\Task\Application\Task\UseCase\GetTask\GetTaskQuery;
use Orbito\Core\Task\Application\Task\UseCase\ListTasks\ListTasksHandler;
use Orbito\Core\Task\Application\Task\UseCase\ListTasks\ListTasksQuery;
use Orbito\Core\Task\Application\Task\UseCase\UpdateTask\UpdateTaskCommand;
use Orbito\Core\Task\Application\Task\UseCase\UpdateTask\UpdateTaskHandler;
use Orbito\Core\Task\Presentation\Task\Http\V1\Request\SaveTaskRequest;
use Orbito\Core\Task\Presentation\Task\Http\V1\Resource\TaskResource;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiExceptionResponder;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\Response;

final readonly class TaskController
{
    public function __construct(
        private ApiExceptionResponder $errors,
    ) {
    }

    public function index(Request $request, ListTasksHandler $handler): Response
    {
        try {
            $tasks = $handler->handle(query: new ListTasksQuery());

            return TaskResource::collection($tasks)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function store(SaveTaskRequest $request, CreateTaskHandler $handler): Response
    {
        try {
            $task = $handler->handle(command: new CreateTaskCommand(title: $request->validatedTitle()));

            return new TaskResource($task)->response($request)->setStatusCode(Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function show(Request $request, GetTaskHandler $handler, string $id): Response
    {
        try {
            $task = $handler->handle(query: new GetTaskQuery(id: Uuid::fromString(value: $id)));

            return new TaskResource($task)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function update(SaveTaskRequest $request, UpdateTaskHandler $handler, string $id): Response
    {
        try {
            $command = new UpdateTaskCommand(
                id: Uuid::fromString(value: $id),
                title: $request->validatedTitle(),
            );
            $task = $handler->handle(command: $command);

            return new TaskResource($task)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function destroy(Request $request, DeleteTaskHandler $handler, string $id): Response
    {
        try {
            $handler->handle(command: new DeleteTaskCommand(id: Uuid::fromString(value: $id)));

            return response()->noContent();
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
