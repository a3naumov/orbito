<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Application\Project\Command\DeleteProject;

use App\Core\Project\Application\Project\Command\DeleteProject\DeleteProjectCommand;
use App\Core\Project\Application\Project\Command\DeleteProject\DeleteProjectHandler;
use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectDoesNotExist;
use App\Core\Project\Domain\Project\Port\Out\ProjectRepository;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(DeleteProjectHandler::class)]
final class DeleteProjectHandlerTest extends TestCase
{
    private const string PROJECT_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    private ProjectRepository&MockObject $projects;
    private DeleteProjectHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projects = $this->createMock(ProjectRepository::class);
        $this->handler = new DeleteProjectHandler($this->projects);
    }

    #[Test]
    public function deletesExistingProject(): void
    {
        $project = self::createProject();

        $this->projects->expects(self::once())
            ->method('findById')
            ->with($project->id)
            ->willReturn($project);

        $this->projects->expects(self::once())
            ->method('delete')
            ->with(self::identicalTo($project));

        $this->handler->execute(new DeleteProjectCommand(self::PROJECT_ID));
    }

    #[Test]
    public function rejectsInvalidIdBeforeLookup(): void
    {
        $this->projects->expects(self::never())->method('findById');
        $this->projects->expects(self::never())->method('delete');

        $this->expectException(InvalidProjectId::class);

        $this->handler->execute(new DeleteProjectCommand('invalid-id'));
    }

    #[Test]
    public function skipsDeleteWhenProjectIsMissing(): void
    {
        $this->projects->expects(self::once())->method('findById')->willReturn(null);
        $this->projects->expects(self::never())->method('delete');

        $this->expectException(ProjectNotFound::class);

        $this->handler->execute(new DeleteProjectCommand(self::PROJECT_ID));
    }

    #[Test]
    public function reportsProjectNotFoundWhenDeletedAfterLookup(): void
    {
        $this->projects->expects(self::once())
            ->method('findById')
            ->willReturn(self::createProject());

        $this->projects->expects(self::once())
            ->method('delete')
            ->willThrowException(new ProjectDoesNotExist());

        $this->expectException(ProjectNotFound::class);

        $this->handler->execute(new DeleteProjectCommand(self::PROJECT_ID));
    }

    private static function createProject(): Project
    {
        return Project::reconstitute(
            id: new ProjectId(new UuidV7(self::PROJECT_ID)),
            name: new ProjectName('Orbito'),
        );
    }
}
