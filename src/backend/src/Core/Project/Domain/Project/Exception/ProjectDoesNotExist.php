<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\Exception;

final class ProjectDoesNotExist extends AbstractProjectException
{
    public function __construct()
    {
        parent::__construct('The project does not exist.');
    }
}
