<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Domain\Project\Aggregate;

use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Project::class)]
final class ProjectTest extends TestCase
{
    private const string UUID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    #[Test]
    public function createsProjectWithGivenIdAndName(): void
    {
        $id = new ProjectId(new UuidV7(self::UUID));

        $project = Project::create($id, new ProjectName('Orbito'));

        self::assertTrue($project->id->equals($id));
        self::assertSame('Orbito', $project->name->value);
    }

    #[Test]
    public function renamesProjectWithoutChangingItsId(): void
    {
        $id = new ProjectId(new UuidV7(self::UUID));
        $project = Project::create($id, new ProjectName('Orbito'));

        $project->rename(new ProjectName('Orbito Board'));

        self::assertSame('Orbito Board', $project->name->value);
        self::assertTrue($project->id->equals($id));
    }
}
