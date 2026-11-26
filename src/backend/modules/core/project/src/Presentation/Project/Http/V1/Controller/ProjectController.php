<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\V1\Controller;

use Illuminate\Http\Request;
use Orbito\Core\Project\Application\Project\UseCase\CreateProject\CreateProjectCommand;
use Orbito\Core\Project\Application\Project\UseCase\CreateProject\CreateProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\DeleteProject\DeleteProjectCommand;
use Orbito\Core\Project\Application\Project\UseCase\DeleteProject\DeleteProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectQuery;
use Orbito\Core\Project\Application\Project\UseCase\ListProjects\ListProjectsHandler;
use Orbito\Core\Project\Application\Project\UseCase\ListProjects\ListProjectsQuery;
use Orbito\Core\Project\Application\Project\UseCase\UpdateProject\UpdateProjectCommand;
use Orbito\Core\Project\Application\Project\UseCase\UpdateProject\UpdateProjectHandler;
use Orbito\Core\Project\Presentation\Project\Http\V1\Request\ProjectNameRequest;
use Orbito\Core\Project\Presentation\Project\Http\V1\Resource\ProjectResource;
use Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception\ApiExceptionResponder;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class ProjectController
{
    public function __construct(
        private ApiExceptionResponder $errors,
    ) {
    }

    public function index(Request $request, ListProjectsHandler $handler): Response
    {
        try {
            $projects = $handler->handle(query: new ListProjectsQuery());

            return ProjectResource::collection($projects)->response($request);
        } catch (Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function store(ProjectNameRequest $request, CreateProjectHandler $handler): Response
    {
        try {
            $project = $handler->handle(command: new CreateProjectCommand(name: $request->validatedName()));

            return new ProjectResource($project)->response($request)->setStatusCode(Response::HTTP_CREATED);
        } catch (Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function show(Request $request, GetProjectHandler $handler, string $id): Response
    {
        try {
            $project = $handler->handle(query: new GetProjectQuery(id: Uuid::fromString(value: $id)));

            return new ProjectResource($project)->response($request);
        } catch (Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function update(ProjectNameRequest $request, UpdateProjectHandler $handler, string $id): Response
    {
        try {
            $command = new UpdateProjectCommand(
                id: Uuid::fromString(value: $id),
                name: $request->validatedName(),
            );
            $project = $handler->handle(command: $command);

            return new ProjectResource($project)->response($request);
        } catch (Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function destroy(Request $request, DeleteProjectHandler $handler, string $id): Response
    {
        try {
            $handler->handle(command: new DeleteProjectCommand(id: Uuid::fromString(value: $id)));

            return response()->noContent();
        } catch (Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
