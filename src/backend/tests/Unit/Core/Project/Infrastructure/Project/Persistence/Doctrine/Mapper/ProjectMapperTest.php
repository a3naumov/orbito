<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Infrastructure\Project\Persistence\Doctrine\Mapper;

use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Mapper\ProjectMapper;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Model\ProjectModel;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectMapper::class)]
final class ProjectMapperTest extends TestCase
{
    private const string UUID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    #[Test]
    public function mapsProjectToModel(): void
    {
        $project = Project::create(
            id: new ProjectId(new UuidV7(self::UUID)),
            name: new ProjectName('Orbito'),
        );

        $model = (new ProjectMapper())->toModel($project);

        self::assertSame(self::UUID, $model->id);
        self::assertSame('Orbito', $model->name);
    }

    #[Test]
    public function reconstitutesProjectFromModel(): void
    {
        $model = new ProjectModel(id: self::UUID, name: 'Orbito Board');

        $project = (new ProjectMapper())->toDomain($model);

        self::assertSame(self::UUID, $project->id->uuid->value);
        self::assertSame('Orbito Board', $project->name->value);
    }

    #[Test]
    public function rejectsUuidV4WhenReconstitutingProject(): void
    {
        $model = new ProjectModel(
            id: '017f22e2-79b0-4cc3-98c4-dc0c0c07398f',
            name: 'Orbito',
        );

        $this->expectException(InvalidUuidV7::class);

        (new ProjectMapper())->toDomain($model);
    }

    #[Test]
    public function rejectsBlankNameWhenReconstitutingProject(): void
    {
        $model = new ProjectModel(id: self::UUID, name: '   ');

        $this->expectException(ProjectNameCannotBeBlank::class);

        (new ProjectMapper())->toDomain($model);
    }
}
