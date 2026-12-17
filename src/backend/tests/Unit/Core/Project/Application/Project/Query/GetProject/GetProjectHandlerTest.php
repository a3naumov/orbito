<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Application\Project\Query\GetProject;

use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Application\Project\Port\Out\ProjectReadRepository;
use App\Core\Project\Application\Project\Query\GetProject\GetProjectHandler;
use App\Core\Project\Application\Project\Query\GetProject\GetProjectQuery;
use App\Core\Project\Application\Project\ReadModel\ProjectView;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(GetProjectHandler::class)]
final class GetProjectHandlerTest extends TestCase
{
    private const string PROJECT_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    #[Test]
    public function returnsProjectById(): void
    {
        $view = new ProjectView(self::PROJECT_ID, 'Orbito');

        $projects = $this->createMock(ProjectReadRepository::class);
        $projects->expects(self::once())
            ->method('findById')
            ->with(new ProjectId(new UuidV7(self::PROJECT_ID)))
            ->willReturn($view);

        $handler = new GetProjectHandler($projects);
        $result = $handler->execute(new GetProjectQuery(self::PROJECT_ID));

        self::assertSame($view, $result);
    }

    #[Test]
    public function rejectsInvalidIdBeforeLookingUpProject(): void
    {
        $projects = $this->createMock(ProjectReadRepository::class);
        $projects->expects(self::never())->method('findById');

        $handler = new GetProjectHandler($projects);

        $this->expectException(InvalidProjectId::class);

        $handler->execute(new GetProjectQuery('invalid-id'));
    }

    #[Test]
    public function throwsProjectNotFoundWhenRepositoryReturnsNull(): void
    {
        $projects = $this->createMock(ProjectReadRepository::class);
        $projects->expects(self::once())->method('findById')->willReturn(null);

        $handler = new GetProjectHandler($projects);

        $this->expectException(ProjectNotFound::class);

        $handler->execute(new GetProjectQuery(self::PROJECT_ID));
    }
}
