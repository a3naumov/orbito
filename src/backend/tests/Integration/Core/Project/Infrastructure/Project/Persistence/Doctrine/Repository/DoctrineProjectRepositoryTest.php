<?php

declare(strict_types=1);

namespace App\Tests\Integration\Core\Project\Infrastructure\Project\Persistence\Doctrine\Repository;

use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectDoesNotExist;
use App\Core\Project\Domain\Project\Exception\ProjectIdAlreadyExists;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Mapper\ProjectMapper;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Repository\DoctrineProjectRepository;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineProjectRepositoryTest extends KernelTestCase
{
    private DoctrineProjectRepository $projects;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projects = new DoctrineProjectRepository(
            self::getContainer()->get(Connection::class),
            new ProjectMapper(),
        );
    }

    #[Test]
    public function rejectsDuplicateProjectId(): void
    {
        $project = self::createProject();
        $this->projects->add($project);

        $this->expectException(ProjectIdAlreadyExists::class);

        $this->projects->add(Project::create($project->id, new ProjectName('Another project')));
    }

    #[Test]
    public function persistsRenamedProject(): void
    {
        $project = self::createProject();
        $this->projects->add($project);

        $project->rename(new ProjectName('Orbito Board'));
        $this->projects->update($project);

        $found = $this->projects->findById($project->id);

        self::assertNotNull($found);
        self::assertSame('Orbito Board', $found->name->value);
    }

    #[Test]
    public function addsAndFindsProjectById(): void
    {
        $project = self::createProject();
        $this->projects->add($project);

        $found = $this->projects->findById($project->id);

        self::assertNotNull($found);
        self::assertTrue($found->id->equals($project->id));
        self::assertSame('Orbito', $found->name->value);
    }

    #[Test]
    public function rejectsUpdateWhenProjectDoesNotExist(): void
    {
        $project = self::createProject();

        $this->expectException(ProjectDoesNotExist::class);

        $this->projects->update($project);
    }

    #[Test]
    public function deletesOnlyTheSpecifiedProject(): void
    {
        $project = self::createProject();
        $other = Project::create(
            id: new ProjectId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c073990')),
            name: $project->name,
        );

        $this->projects->add($project);
        $this->projects->add($other);

        $this->projects->delete($project);

        self::assertNull($this->projects->findById($project->id));
        self::assertNotNull($this->projects->findById($other->id));
    }

    #[Test]
    public function rejectsDeleteWhenProjectDoesNotExist(): void
    {
        $project = self::createProject();

        $this->expectException(ProjectDoesNotExist::class);

        $this->projects->delete($project);
    }

    #[Test]
    public function returnsNullWhenProjectDoesNotExist(): void
    {
        $this->projects->add(self::createProject());
        $missingId = new ProjectId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c073990'));

        self::assertNull($this->projects->findById($missingId));
    }

    private static function createProject(): Project
    {
        return Project::create(
            id: new ProjectId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c07398f')),
            name: new ProjectName('Orbito'),
        );
    }
}
