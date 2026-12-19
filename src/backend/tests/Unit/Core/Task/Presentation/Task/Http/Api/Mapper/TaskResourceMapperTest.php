<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Presentation\Task\Http\Api\Mapper;

use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskResult;
use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskResult;
use App\Core\Task\Application\Task\ReadModel\TaskView;
use App\Core\Task\Presentation\Task\Http\Api\Mapper\TaskResourceMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(TaskResourceMapper::class)]
final class TaskResourceMapperTest extends TestCase
{
    #[Test]
    public function mapsCreateTaskResultToResource(): void
    {
        $result = new CreateTaskResult(
            id: '017f22e2-79b0-7cc3-98c4-dc0c0c07398f',
            title: 'Write tests',
        );

        $resource = (new TaskResourceMapper())->fromCreateTaskResult($result);

        self::assertSame($result->id, $resource->id);
        self::assertSame($result->title, $resource->title);
    }

    #[Test]
    public function mapsTaskViewToResource(): void
    {
        $view = new TaskView(
            id: '017f22e2-79b0-7cc3-98c4-dc0c0c073990',
            title: 'Review tests',
        );

        $resource = (new TaskResourceMapper())->fromTaskView($view);

        self::assertSame($view->id, $resource->id);
        self::assertSame($view->title, $resource->title);
    }

    #[Test]
    public function mapsRenameTaskResultToResource(): void
    {
        $result = new RenameTaskResult(
            id: '017f22e2-79b0-7cc3-98c4-dc0c0c073991',
            title: 'Review tests',
        );

        $resource = (new TaskResourceMapper())->fromRenameTaskResult($result);

        self::assertSame($result->id, $resource->id);
        self::assertSame($result->title, $resource->title);
    }
}
