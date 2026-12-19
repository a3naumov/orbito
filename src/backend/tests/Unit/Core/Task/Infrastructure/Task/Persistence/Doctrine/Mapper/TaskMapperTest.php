<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Infrastructure\Task\Persistence\Doctrine\Mapper;

use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Mapper\TaskMapper;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Model\TaskModel;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(TaskMapper::class)]
final class TaskMapperTest extends TestCase
{
    private const string UUID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    #[Test]
    public function mapsTaskToModel(): void
    {
        $task = Task::create(
            id: new TaskId(new UuidV7(self::UUID)),
            title: new TaskTitle('Write tests'),
        );

        $model = (new TaskMapper())->toModel($task);

        self::assertSame(self::UUID, $model->id);
        self::assertSame('Write tests', $model->title);
    }

    #[Test]
    public function reconstitutesTaskFromModel(): void
    {
        $model = new TaskModel(id: self::UUID, title: 'Review tests');

        $task = (new TaskMapper())->toDomain($model);

        self::assertSame(self::UUID, $task->id->uuid->value);
        self::assertSame('Review tests', $task->title->value);
    }

    #[Test]
    public function rejectsUuidV4WhenReconstitutingTask(): void
    {
        $model = new TaskModel(
            id: '017f22e2-79b0-4cc3-98c4-dc0c0c07398f',
            title: 'Write tests',
        );

        $this->expectException(InvalidUuidV7::class);

        (new TaskMapper())->toDomain($model);
    }

    #[Test]
    public function rejectsBlankTitleWhenReconstitutingTask(): void
    {
        $model = new TaskModel(id: self::UUID, title: '   ');

        $this->expectException(TaskTitleCannotBeBlank::class);

        (new TaskMapper())->toDomain($model);
    }
}
