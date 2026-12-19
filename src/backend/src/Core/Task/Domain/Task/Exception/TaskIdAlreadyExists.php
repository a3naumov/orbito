<?php

declare(strict_types=1);

namespace App\Core\Task\Domain\Task\Exception;

final class TaskIdAlreadyExists extends AbstractTaskException
{
    public function __construct()
    {
        parent::__construct('A task with this ID already exists.');
    }
}
