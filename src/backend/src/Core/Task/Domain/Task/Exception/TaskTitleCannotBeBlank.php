<?php

declare(strict_types=1);

namespace App\Core\Task\Domain\Task\Exception;

final class TaskTitleCannotBeBlank extends AbstractTaskException
{
    public function __construct()
    {
        parent::__construct('Task title must not be blank.');
    }
}
