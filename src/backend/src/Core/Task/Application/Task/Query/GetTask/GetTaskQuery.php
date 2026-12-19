<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Query\GetTask;

final readonly class GetTaskQuery
{
    public function __construct(public string $id)
    {
    }
}
