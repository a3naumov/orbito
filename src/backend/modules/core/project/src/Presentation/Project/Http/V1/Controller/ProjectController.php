<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\V1\Controller;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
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
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectController
{
    public function index(ListProjectsHandler $handler): AnonymousResourceCollection
    {
        return ProjectResource::collection($handler->handle(query: new ListProjectsQuery()));
    }

    public function store(ProjectNameRequest $request, CreateProjectHandler $handler): JsonResponse
    {
        $project = $handler->handle(command: new CreateProjectCommand(name: $request->validated('name')));

        return new ProjectResource($project)->response()->setStatusCode(201);
    }

    public function show(GetProjectHandler $handler, string $id): ProjectResource
    {
        $project = $handler->handle(query: new GetProjectQuery(id: Uuid::fromString(value: $id)));

        return new ProjectResource($project);
    }

    public function update(ProjectNameRequest $request, UpdateProjectHandler $handler, string $id): ProjectResource
    {
        $command = new UpdateProjectCommand(
            id: Uuid::fromString(value: $id),
            name: $request->validated('name'),
        );
        $project = $handler->handle(command: $command);

        return new ProjectResource($project);
    }

    public function destroy(DeleteProjectHandler $handler, string $id): Response
    {
        $handler->handle(command: new DeleteProjectCommand(id: Uuid::fromString(value: $id)));

        return response()->noContent();
    }
}
