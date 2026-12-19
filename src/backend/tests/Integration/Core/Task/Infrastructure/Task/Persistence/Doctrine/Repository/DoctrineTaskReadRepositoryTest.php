<?php

declare(strict_types=1);

namespace App\Tests\Integration\Core\Task\Infrastructure\Task\Persistence\Doctrine\Repository;

use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Repository\DoctrineTaskReadRepository;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineTaskReadRepositoryTest extends KernelTestCase
{
    private const string TASK_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    private DoctrineTaskReadRepository $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $connection = self::getContainer()->get(Connection::class);
        $this->tasks = new DoctrineTaskReadRepository($connection);

        $connection->executeStatement(
            'INSERT INTO tasks (id, title) VALUES (:id, :title)',
            ['id' => self::TASK_ID, 'title' => 'Write tests'],
        );
    }

    #[Test]
    public function returnsTaskViewById(): void
    {
        $id = new TaskId(new UuidV7(self::TASK_ID));

        $view = $this->tasks->findById($id);

        self::assertNotNull($view);
        self::assertSame(self::TASK_ID, $view->id);
        self::assertSame('Write tests', $view->title);
    }

    #[Test]
    public function returnsNullWhenTaskDoesNotExist(): void
    {
        $missingId = new TaskId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c073990'));

        self::assertNull($this->tasks->findById($missingId));
    }
}
