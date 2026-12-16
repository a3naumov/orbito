<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Application\Project\Command\CreateProject;

use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectCommand;
use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectHandler;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectIdConflict;
use App\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectIdAlreadyExists;
use App\Core\Project\Domain\Project\Port\Out\ProjectRepository;
use App\Shared\Identifier\Application\Uuid\Port\Out\UuidGenerator;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CreateProjectHandler::class)]
final class CreateProjectHandlerTest extends TestCase
{
    #[Test]
    public function savesProjectAndReturnsItsIdAndNormalizedName(): void
    {
        $uuid = new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f');

        $generator = $this->createStub(UuidGenerator::class);
        $generator->method('generate')->willReturn($uuid);

        $projects = $this->createMock(ProjectRepository::class);
        $projects->expects(self::once())->method('add')->with(self::callback(
            static fn (Project $project): bool => $uuid->value === $project->id->uuid->value
                && 'Orbito' === $project->name->value,
        ));

        $handler = new CreateProjectHandler($projects, $generator);
        $result = $handler->execute(new CreateProjectCommand('  Orbito  '));

        self::assertSame($uuid->value, $result->id);
        self::assertSame('Orbito', $result->name);
    }

    #[Test]
    public function rejectsBlankNameBeforeGeneratingIdOrSavingProject(): void
    {
        $generator = $this->createMock(UuidGenerator::class);
        $generator->expects(self::never())->method('generate');

        $projects = $this->createMock(ProjectRepository::class);
        $projects->expects(self::never())->method('add');

        $handler = new CreateProjectHandler($projects, $generator);

        $this->expectException(InvalidProjectName::class);

        $handler->execute(new CreateProjectCommand('   '));
    }

    #[Test]
    public function skipsSavingWhenIdGenerationFails(): void
    {
        $generator = $this->createStub(UuidGenerator::class);
        $generator->method('generate')->willThrowException(new InvalidUuidV7());

        $projects = $this->createMock(ProjectRepository::class);
        $projects->expects(self::never())->method('add');

        $handler = new CreateProjectHandler($projects, $generator);

        $this->expectException(ProjectIdGenerationFailed::class);

        $handler->execute(new CreateProjectCommand('Orbito'));
    }

    #[Test]
    public function reportsConflictWhenProjectIdAlreadyExists(): void
    {
        $uuid = new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f');
        $generator = $this->createStub(UuidGenerator::class);
        $generator->method('generate')->willReturn($uuid);

        $projects = $this->createMock(ProjectRepository::class);
        $projects->expects(self::once())
            ->method('add')
            ->willThrowException(new ProjectIdAlreadyExists());

        $handler = new CreateProjectHandler($projects, $generator);

        $this->expectException(ProjectIdConflict::class);

        $handler->execute(new CreateProjectCommand('Orbito'));
    }

}
