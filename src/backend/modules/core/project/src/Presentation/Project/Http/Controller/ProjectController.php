<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\Controller;

use Illuminate\Http\Request;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Application\Project\UseCase\CreateProject\CreateProjectCommand;
use Orbito\Core\Project\Application\Project\UseCase\CreateProject\CreateProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\DeleteProject\DeleteProjectCommand;
use Orbito\Core\Project\Application\Project\UseCase\DeleteProject\DeleteProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetOwnedProject\GetOwnedProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetOwnedProject\GetOwnedProjectQuery;
use Orbito\Core\Project\Application\Project\UseCase\ListProjects\ListProjectsHandler;
use Orbito\Core\Project\Application\Project\UseCase\ListProjects\ListProjectsQuery;
use Orbito\Core\Project\Application\Project\UseCase\UpdateProject\UpdateProjectCommand;
use Orbito\Core\Project\Application\Project\UseCase\UpdateProject\UpdateProjectHandler;
use Orbito\Core\Project\Presentation\Project\Http\Request\ListProjectsRequest;
use Orbito\Core\Project\Presentation\Project\Http\Request\ProjectDetailsRequest;
use Orbito\Core\Project\Presentation\Project\Http\Resource\ProjectResource;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiExceptionResponder;
use Orbito\Shared\ApiKit\Infrastructure\Pagination\Adapter\Laravel\Response\PageResponseFactory;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\Response;

final readonly class ProjectController
{
    public function __construct(
        private ApiExceptionResponder $errors,
        private PageResponseFactory $pages,
    ) {
    }

    /**
     * @response array{data: list<ProjectResource>, meta: array{current_page: int, per_page: int, total: int, last_page: int}}
     */
    public function index(ListProjectsRequest $request, ListProjectsHandler $handler): Response
    {
        try {
            $projects = $handler->handle(query: new ListProjectsQuery(
                pagination: $request->parameters(),
                sorting: $request->sorting(),
            ));

            return $this->pages->make(
                page: $projects,
                request: $request,
                resource: static fn (ProjectData $project): ProjectResource => new ProjectResource($project),
            );
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function store(ProjectDetailsRequest $request, CreateProjectHandler $handler): Response
    {
        try {
            $project = $handler->handle(command: new CreateProjectCommand(...$request->details()));

            return new ProjectResource($project)->response($request)->setStatusCode(Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function show(Request $request, GetOwnedProjectHandler $handler, string $id): Response
    {
        try {
            $project = $handler->handle(query: new GetOwnedProjectQuery(id: Uuid::fromString(value: $id)));

            return new ProjectResource($project)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function update(ProjectDetailsRequest $request, UpdateProjectHandler $handler, string $id): Response
    {
        try {
            $command = new UpdateProjectCommand(
                ...$request->details(),
                id: Uuid::fromString(value: $id),
            );
            $project = $handler->handle(command: $command);

            return new ProjectResource($project)->response($request);
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }

    public function destroy(Request $request, DeleteProjectHandler $handler, string $id): Response
    {
        try {
            $handler->handle(command: new DeleteProjectCommand(id: Uuid::fromString(value: $id)));

            return response()->noContent();
        } catch (\Throwable $exception) {
            return $this->errors->respond(request: $request, exception: $exception);
        }
    }
}
