<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Presentation\Project\Http\Api\Mapper;

use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectResult;
use App\Core\Project\Application\Project\Command\RenameProject\RenameProjectResult;
use App\Core\Project\Application\Project\ReadModel\ProjectView;
use App\Core\Project\Presentation\Project\Http\Api\Mapper\ProjectResourceMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectResourceMapper::class)]
final class ProjectResourceMapperTest extends TestCase
{
    #[Test]
    public function mapsCreateProjectResultToResource(): void
    {
        $result = new CreateProjectResult(
            id: '017f22e2-79b0-7cc3-98c4-dc0c0c07398f',
            name: 'Orbito',
        );

        $resource = (new ProjectResourceMapper())->fromCreateProjectResult($result);

        self::assertSame($result->id, $resource->id);
        self::assertSame($result->name, $resource->name);
    }

    #[Test]
    public function mapsProjectViewToResource(): void
    {
        $view = new ProjectView(
            id: '017f22e2-79b0-7cc3-98c4-dc0c0c073990',
            name: 'Orbito Board',
        );

        $resource = (new ProjectResourceMapper())->fromProjectView($view);

        self::assertSame($view->id, $resource->id);
        self::assertSame($view->name, $resource->name);
    }

    #[Test]
    public function mapsRenameProjectResultToResource(): void
    {
        $result = new RenameProjectResult(
            id: '017f22e2-79b0-7cc3-98c4-dc0c0c073991',
            name: 'Orbito Board',
        );

        $resource = (new ProjectResourceMapper())->fromRenameProjectResult($result);

        self::assertSame($result->id, $resource->id);
        self::assertSame($result->name, $resource->name);
    }
}
