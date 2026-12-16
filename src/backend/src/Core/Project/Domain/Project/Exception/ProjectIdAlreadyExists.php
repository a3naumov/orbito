<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\Exception;

final class ProjectIdAlreadyExists extends AbstractProjectException
{
    public function __construct()
    {
        parent::__construct('A project with this ID already exists.');
    }
}
