<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\Exception;

final class ProjectNameCannotBeBlank extends AbstractProjectException
{
    public function __construct()
    {
        parent::__construct('Project name must not be blank.');
    }
}
