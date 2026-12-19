<?php

declare(strict_types=1);

namespace App\Core\Task\Presentation\Task\Http\Api\Controller;

use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskCommand;
use App\Core\Task\Application\Task\Command\DeleteTask\DeleteTaskCommand;
use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskCommand;
use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskIdConflict;
use App\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Application\Task\Port\In\CreateTaskUseCase;
use App\Core\Task\Application\Task\Port\In\DeleteTaskUseCase;
use App\Core\Task\Application\Task\Port\In\GetTaskUseCase;
use App\Core\Task\Application\Task\Port\In\RenameTaskUseCase;
use App\Core\Task\Application\Task\Query\GetTask\GetTaskQuery;
use App\Core\Task\Presentation\Task\Http\Api\Mapper\TaskResourceMapper;
use App\Core\Task\Presentation\Task\Http\Api\Request\CreateTaskRequest;
use App\Core\Task\Presentation\Task\Http\Api\Request\RenameTaskRequest;
use App\Core\Task\Presentation\Task\Http\Api\Resource\TaskResource;
use App\Shared\ErrorHandling\Presentation\Error\Http\Api\Response\ProblemDetailsResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\Serialize;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/api/tasks', name: 'app.api.task.')]
final readonly class TaskController
{
    public function __construct(
        private TaskResourceMapper $mapper,
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[Serialize(code: Response::HTTP_CREATED)]
    public function create(
        #[MapRequestPayload(acceptFormat: 'json')]
        CreateTaskRequest $request,
        CreateTaskUseCase $useCase,
    ): TaskResource|ProblemDetailsResponse {
        try {
            $result = $useCase->execute(
                new CreateTaskCommand($request->title),
            );
        } catch (InvalidTaskTitle) {
            return new ProblemDetailsResponse(Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (TaskIdConflict) {
            return new ProblemDetailsResponse(Response::HTTP_CONFLICT);
        } catch (TaskIdGenerationFailed) {
            return new ProblemDetailsResponse(Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->mapper->fromCreateTaskResult($result);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    #[Serialize]
    public function show(
        string $id,
        GetTaskUseCase $useCase,
    ): TaskResource|ProblemDetailsResponse {
        try {
            $task = $useCase->execute(new GetTaskQuery($id));
        } catch (InvalidTaskId) {
            return new ProblemDetailsResponse(Response::HTTP_BAD_REQUEST);
        } catch (TaskNotFound) {
            return new ProblemDetailsResponse(Response::HTTP_NOT_FOUND);
        }

        return $this->mapper->fromTaskView($task);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'])]
    #[Serialize]
    public function update(
        string $id,
        #[MapRequestPayload(acceptFormat: 'json')]
        RenameTaskRequest $request,
        RenameTaskUseCase $useCase,
    ): TaskResource|ProblemDetailsResponse {
        try {
            $result = $useCase->execute(
                new RenameTaskCommand(
                    id: $id,
                    title: $request->title,
                ),
            );
        } catch (InvalidTaskId) {
            return new ProblemDetailsResponse(Response::HTTP_BAD_REQUEST);
        } catch (InvalidTaskTitle) {
            return new ProblemDetailsResponse(Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (TaskNotFound) {
            return new ProblemDetailsResponse(Response::HTTP_NOT_FOUND);
        }

        return $this->mapper->fromRenameTaskResult($result);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(
        string $id,
        DeleteTaskUseCase $useCase,
    ): Response {
        try {
            $useCase->execute(new DeleteTaskCommand($id));
        } catch (InvalidTaskId) {
            return new ProblemDetailsResponse(Response::HTTP_BAD_REQUEST);
        } catch (TaskNotFound) {
            return new ProblemDetailsResponse(Response::HTTP_NOT_FOUND);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
