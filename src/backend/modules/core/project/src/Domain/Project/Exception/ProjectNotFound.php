<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\Exception;

use RuntimeException;

final class ProjectNotFound extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Project not found.');
    }
}
