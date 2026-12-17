<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Application\Project\Command\RenameProject;

use App\Core\Project\Application\Project\Command\RenameProject\RenameProjectCommand;
use App\Core\Project\Application\Project\Command\RenameProject\RenameProjectHandler;
use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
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

#[CoversClass(RenameProjectHandler::class)]
final class RenameProjectHandlerTest extends TestCase
{
    private const string PROJECT_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    private ProjectRepository&MockObject $projects;
    private RenameProjectHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projects = $this->createMock(ProjectRepository::class);
        $this->handler = new RenameProjectHandler($this->projects);
    }

    #[Test]
    public function savesRenamedProjectAndReturnsNormalizedName(): void
    {
        $project = self::createProject();

        $this->projects->expects(self::once())
            ->method('findById')
            ->with($project->id)
            ->willReturn($project);

        $this->projects->expects(self::once())
            ->method('update')
            ->with(self::callback(
                static fn (Project $saved): bool => $saved === $project
                    && 'Orbito Board' === $saved->name->value,
            ));

        $result = $this->handler->execute(
            new RenameProjectCommand(self::PROJECT_ID, '  Orbito Board  '),
        );

        self::assertSame(self::PROJECT_ID, $result->id);
        self::assertSame('Orbito Board', $result->name);
    }

    #[Test]
    public function rejectsInvalidIdBeforeLookup(): void
    {
        $this->projects->expects(self::never())->method('findById');
        $this->projects->expects(self::never())->method('update');

        $this->expectException(InvalidProjectId::class);

        $this->handler->execute(new RenameProjectCommand('invalid-id', 'Orbito Board'));
    }

    #[Test]
    public function rejectsBlankNameBeforeLookup(): void
    {
        $this->projects->expects(self::never())->method('findById');
        $this->projects->expects(self::never())->method('update');

        $this->expectException(InvalidProjectName::class);

        $this->handler->execute(new RenameProjectCommand(self::PROJECT_ID, '   '));
    }

    #[Test]
    public function skipsUpdateWhenProjectIsMissing(): void
    {
        $this->projects->expects(self::once())->method('findById')->willReturn(null);
        $this->projects->expects(self::never())->method('update');

        $this->expectException(ProjectNotFound::class);

        $this->handler->execute(new RenameProjectCommand(self::PROJECT_ID, 'Orbito Board'));
    }

    #[Test]
    public function reportsProjectNotFoundWhenDeletedBeforeUpdate(): void
    {
        $this->projects->expects(self::once())
            ->method('findById')
            ->willReturn(self::createProject());

        $this->projects->expects(self::once())
            ->method('update')
            ->willThrowException(new ProjectDoesNotExist());

        $this->expectException(ProjectNotFound::class);

        $this->handler->execute(new RenameProjectCommand(self::PROJECT_ID, 'Orbito Board'));
    }

    private static function createProject(): Project
    {
        return Project::reconstitute(
            id: new ProjectId(new UuidV7(self::PROJECT_ID)),
            name: new ProjectName('Orbito'),
        );
    }
}
