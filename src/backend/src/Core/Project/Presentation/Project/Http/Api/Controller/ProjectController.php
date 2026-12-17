<?php

declare(strict_types=1);

namespace App\Core\Project\Presentation\Project\Http\Api\Controller;

use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectCommand;
use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectIdConflict;
use App\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Application\Project\Port\In\CreateProjectUseCase;
use App\Core\Project\Application\Project\Port\In\GetProjectUseCase;
use App\Core\Project\Application\Project\Query\GetProject\GetProjectQuery;
use App\Core\Project\Presentation\Project\Http\Api\Mapper\ProjectResourceMapper;
use App\Core\Project\Presentation\Project\Http\Api\Request\CreateProjectRequest;
use App\Core\Project\Presentation\Project\Http\Api\Resource\ProjectResource;
use App\Shared\ErrorHandling\Presentation\Error\Http\Api\Response\ProblemDetailsResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\Serialize;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/api/projects', name: 'app.api.project.')]
final class ProjectController
{
    #[Route('', name: 'create', methods: ['POST'])]
    #[Serialize(code: Response::HTTP_CREATED)]
    public function create(
        #[MapRequestPayload(acceptFormat: 'json')]
        CreateProjectRequest $request,
        CreateProjectUseCase $useCase,
        ProjectResourceMapper $mapper,
    ): ProjectResource|ProblemDetailsResponse {
        try {
            $result = $useCase->execute(
                new CreateProjectCommand($request->name),
            );
        } catch (InvalidProjectName) {
            return new ProblemDetailsResponse(Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (ProjectIdConflict) {
            return new ProblemDetailsResponse(Response::HTTP_CONFLICT);
        } catch (ProjectIdGenerationFailed) {
            return new ProblemDetailsResponse(Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $mapper->fromCreateProjectResult($result);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    #[Serialize]
    public function show(
        string $id,
        GetProjectUseCase $useCase,
        ProjectResourceMapper $mapper,
    ): ProjectResource|ProblemDetailsResponse {
        try {
            $project = $useCase->execute(new GetProjectQuery($id));
        } catch (InvalidProjectId) {
            return new ProblemDetailsResponse(Response::HTTP_BAD_REQUEST);
        } catch (ProjectNotFound) {
            return new ProblemDetailsResponse(Response::HTTP_NOT_FOUND);
        }

        return $mapper->fromProjectView($project);
    }
}
