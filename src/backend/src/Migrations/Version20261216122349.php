<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216122349 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the projects table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            <<<'SQL'
            CREATE TABLE projects (
                id UUID NOT NULL,
                name TEXT NOT NULL,
                PRIMARY KEY (id)
            );
            SQL,
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE projects');
    }
}
