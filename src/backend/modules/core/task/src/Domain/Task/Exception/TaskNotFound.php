<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Domain\Task\Exception;

final class TaskNotFound extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Task not found.');
    }
}
