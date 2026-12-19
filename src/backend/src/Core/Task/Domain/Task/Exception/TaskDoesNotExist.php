<?php

declare(strict_types=1);

namespace App\Core\Task\Domain\Task\Exception;

final class TaskDoesNotExist extends AbstractTaskException
{
    public function __construct()
    {
        parent::__construct('The task does not exist.');
    }
}
