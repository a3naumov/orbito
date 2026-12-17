<?php

declare(strict_types=1);

namespace App\Tests\Integration\Core\Project\Infrastructure\Project\Persistence\Doctrine\Repository;

use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Repository\DoctrineProjectReadRepository;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineProjectReadRepositoryTest extends KernelTestCase
{
    private const string PROJECT_ID = '017f22e2-79b0-7cc3-98c4-dc0c0c07398f';

    private DoctrineProjectReadRepository $projects;

    protected function setUp(): void
    {
        parent::setUp();

        $connection = self::getContainer()->get(Connection::class);
        $this->projects = new DoctrineProjectReadRepository($connection);

        $connection->executeStatement(
            'INSERT INTO projects (id, name) VALUES (:id, :name)',
            ['id' => self::PROJECT_ID, 'name' => 'Orbito'],
        );
    }

    #[Test]
    public function returnsProjectViewById(): void
    {
        $id = new ProjectId(new UuidV7(self::PROJECT_ID));

        $view = $this->projects->findById($id);

        self::assertNotNull($view);
        self::assertSame(self::PROJECT_ID, $view->id);
        self::assertSame('Orbito', $view->name);
    }

    #[Test]
    public function returnsNullWhenProjectDoesNotExist(): void
    {
        $missingId = new ProjectId(new UuidV7('017f22e2-79b0-7cc3-98c4-dc0c0c073990'));

        self::assertNull($this->projects->findById($missingId));
    }
}
