<?php

declare(strict_types=1);

namespace App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'projects')]
final class ProjectModel
{
    public function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'NONE')]
        #[ORM\Column(
            name: 'id',
            type: Types::GUID,
            nullable: false,
            insertable: true,
            updatable: false,
        )]
        public readonly string $id,

        #[ORM\Column(
            name: 'name',
            type: Types::TEXT,
            unique: false,
            nullable: false,
            insertable: true,
            updatable: true,
            index: false,
        )]
        public string $name,
    ) {
    }
}
