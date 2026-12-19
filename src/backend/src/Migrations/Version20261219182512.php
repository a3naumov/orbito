<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219182512 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the tasks table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            <<<'SQL'
            CREATE TABLE tasks (
                id UUID NOT NULL,
                title TEXT NOT NULL,
                PRIMARY KEY (id)
            );
            SQL,
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tasks');
    }
}
